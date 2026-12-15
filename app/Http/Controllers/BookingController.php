<?php

namespace App\Http\Controllers;

use App\Mail\ReservationCreatedMail;
use App\Models\Lapangan;
use App\Models\JadwalTutup;
use App\Models\Reservasi;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class BookingController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Booking/Create', [
            'courts' => Lapangan::where('status', 'aktif')->orderBy('nama')->get(),
            'today' => now(config('app.timezone'))->toDateString(),
            'selectedCourtId' => $request->integer('lapangan_id') ?: null,
            'closedDates' => JadwalTutup::query()
                ->whereDate('tanggal', '>=', today())
                ->orderBy('tanggal')
                ->get()
                ->map(fn (JadwalTutup $closure): string => $closure->tanggal->toDateString())
                ->values(),
        ]);
    }

    public function store(Request $request, BookingService $service): RedirectResponse
    {
        $data = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'durasi' => ['required', 'integer', 'in:1,2,3'],
        ]);
        $reservasi = $service->create($request->user()->id, $data);
        Mail::to($request->user())->queue(new ReservationCreatedMail($reservasi->load(['user', 'lapangan'])));

        return redirect()->route('transactions.show', $reservasi)->with('success', 'Reservasi dibuat. Selesaikan pembayaran dalam 15 menit.');
    }

    public function availability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'durasi' => ['required', 'integer', 'in:1,2,3'],
        ]);
        $date = Carbon::createFromFormat('Y-m-d', $data['tanggal'], config('app.timezone'))->startOfDay();
        $duration = (int) $data['durasi'];
        $courts = Lapangan::query()->where('status', 'aktif')->orderBy('nama')->get();
        $closedDates = JadwalTutup::query()
            ->whereDate('tanggal', '>=', $date)
            ->whereDate('tanggal', '<=', $date->copy()->addDay())
            ->get()
            ->map(fn (JadwalTutup $closure): string => $closure->tanggal->toDateString());
        $closed = $closedDates->contains($date->toDateString());

        $availability = $courts->map(function (Lapangan $court) use ($date, $duration, $closed, $closedDates): array {
            $reservations = Reservasi::query()
                ->where('lapangan_id', $court->id)
                ->whereBetween('tanggal', [$date->toDateString(), $date->copy()->addDay()->toDateString()])
                ->where(fn ($query) => $query->whereIn('status', ['disetujui', 'menunggu_persetujuan'])->orWhere(fn ($pending) => $pending->where('status', 'pending_payment')->where('expires_at', '>', now())))
                ->get(['tanggal', 'jam_mulai', 'jam_selesai']);

            $slots = collect();
            for ($hour = 7; $hour <= 23; $hour++) {
                $start = $date->copy()->setTime($hour, 0);
                $end = (clone $start)->addHours($duration);
                $overlapsClosedDate = $closedDates->contains(fn (string $closedDate): bool =>
                    $closedDate >= $start->toDateString() && $closedDate <= $end->toDateString()
                );
                if ($overlapsClosedDate || ($date->isToday() && $start->hour < now(config('app.timezone'))->hour)) {
                    continue;
                }
                $isBusy = $reservations->contains(fn (Reservasi $reservation): bool =>
                    Carbon::createFromFormat('Y-m-d H:i:s', substr((string) $reservation->getRawOriginal('tanggal'), 0, 10).' '.$reservation->jam_mulai, config('app.timezone'))->lt($end)
                    && $this->reservationEnd($reservation)->gt($start)
                );
                if (! $isBusy) {
                    $slots->push($start->format('H:i'));
                }
            }

            return [
                'id' => $court->id,
                'nama' => $court->nama,
                'harga_per_jam' => $court->harga_per_jam,
                'slots' => $slots->values(),
                'closed' => $closed,
            ];
        });

        return response()->json(['courts' => $availability->values()]);
    }

    private function reservationEnd(Reservasi $reservation): Carbon
    {
        $date = substr((string) $reservation->getRawOriginal('tanggal'), 0, 10);
        $start = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_mulai, config('app.timezone'));
        $end = Carbon::createFromFormat('Y-m-d H:i:s', $date.' '.$reservation->jam_selesai, config('app.timezone'));
        return $end->lte($start) ? $end->addDay() : $end;
    }

    public function cancel(Request $request, Reservasi $reservasi): RedirectResponse
    {
        abort_unless($request->user()->id === $reservasi->user_id || $request->user()->isAdmin(), 403);
        abort_if(
            in_array($reservasi->status, ['disetujui', 'menunggu_persetujuan'], true) || $reservasi->pembayaran?->status === 'paid',
            422,
            'Reservasi berbayar membutuhkan proses refund admin.'
        );
        $reservasi->update(['status' => 'dibatalkan']);
        $reservasi->pembayaran?->update(['status' => 'failed']);
        return back()->with('success', 'Reservasi dibatalkan.');
    }
}
