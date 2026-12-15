<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Services\Booking\ExpirePendingReservation;
use App\Services\Payment\MidtransService;
use App\Services\Payment\PaymentStatusUpdater;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $reservations = $request->user()->reservasis()
            ->whereIn('status', ['disetujui', 'selesai'])
            ->get(['tanggal', 'jam_mulai', 'jam_selesai', 'status']);
        $now = now();
        $upcoming = $reservations->filter(function (Reservasi $reservation) use ($now): bool {
            [, $end] = $this->reservationPeriod($reservation);
            return $end->greaterThanOrEqualTo($now) && $reservation->status === 'disetujui';
        })->count();
        $playedHours = $reservations->sum(function (Reservasi $reservation) use ($now): int {
            [$start, $end] = $this->reservationPeriod($reservation);
            return $end->lessThanOrEqualTo($now) ? max(0, $start->diffInHours($end)) : 0;
        });
        return Inertia::render('Dashboard', ['stats' => ['upcoming' => $upcoming, 'played_hours' => $playedHours]]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function reservationPeriod(Reservasi $reservation): array
    {
        $date = substr((string) $reservation->getRawOriginal('tanggal'), 0, 10);
        $timezone = config('app.timezone');
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_mulai, $timezone);
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_selesai, $timezone);
        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }
        return [$start, $end];
    }

    public function index(Request $request): Response
    {
        return Inertia::render('Transactions/Index', [
            'transactions' => $request->user()->reservasis()->with(['lapangan', 'pembayaran'])->latest()->get(),
        ]);
    }

    public function show(Request $request, Reservasi $reservasi): Response
    {
        abort_unless($request->user()->id === $reservasi->user_id || $request->user()->isAdmin(), 403);
        return Inertia::render('Transactions/Show', ['transaction' => $reservasi->load(['lapangan', 'pembayaran', 'user'])]);
    }

    public function pay(
        Request $request,
        Reservasi $reservasi,
        MidtransService $midtrans,
        ExpirePendingReservation $expiration,
    ): RedirectResponse {
        abort_unless($request->user()->id === $reservasi->user_id, 403);
        $expiration->expireIfDue($reservasi->id);
        $reservasi->refresh()->load('pembayaran', 'user', 'lapangan');
        abort_if(
            $reservasi->status !== 'pending_payment'
                || ! $reservasi->expires_at
                || $reservasi->expires_at->isPast()
                || $reservasi->pembayaran?->status !== 'pending',
            422,
            'Transaksi tidak dapat dibayar.'
        );
        $token = $midtrans->createSnapToken($reservasi);
        return back()->with('snap_token', $token);
    }

    public function status(Request $request, Reservasi $reservasi): JsonResponse
    {
        abort_unless($request->user()->id === $reservasi->user_id, 403);

        return response()->json([
            'reservation_status' => $reservasi->status,
            'payment_status' => $reservasi->pembayaran?->status,
        ]);
    }

    public function syncStatus(
        Request $request,
        Reservasi $reservasi,
        MidtransService $midtrans,
        PaymentStatusUpdater $statusUpdater,
    ): JsonResponse {
        abort_unless($request->user()->id === $reservasi->user_id, 403);
        $data = $request->validate(['transaction_id' => ['required', 'string', 'max:255']]);
        $transaction = $midtrans->transactionStatus($data['transaction_id']);

        abort_unless(($transaction['transaction_id'] ?? null) === $data['transaction_id'], 422, 'ID transaksi Midtrans tidak cocok.');
        abort_unless($midtrans->matchesLocalPayment($transaction, $reservasi), 422, 'Transaksi Midtrans tidak cocok dengan reservasi ini.');

        $statusUpdater->apply($reservasi, $transaction);
        $updatedReservation = $reservasi->fresh('pembayaran');

        return response()->json([
            'reservation_status' => $updatedReservation->status,
            'payment_status' => $updatedReservation->pembayaran?->status,
        ]);
    }
}
