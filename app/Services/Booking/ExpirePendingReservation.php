<?php

namespace App\Services\Booking;

use App\Mail\ReservationStatusMail;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class ExpirePendingReservation
{
    public function expireIfDue(int $reservationId): bool
    {
        $reservation = DB::transaction(function () use ($reservationId): ?Reservasi {
            $reservation = Reservasi::query()
                ->whereKey($reservationId)
                ->lockForUpdate()
                ->first();

            if (
                ! $reservation
                || $reservation->status !== 'pending_payment'
                || ! $reservation->expires_at
                || $reservation->expires_at->isFuture()
            ) {
                return null;
            }

            $payment = Pembayaran::query()
                ->where('reservasi_id', $reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status !== 'pending') {
                return null;
            }

            $payment->update(['status' => 'expired']);
            $reservation->update(['status' => 'expired']);

            return $reservation->fresh(['user', 'lapangan', 'pembayaran']);
        });

        if (! $reservation) {
            return false;
        }

        Mail::to($reservation->user)
            ->queue(new ReservationStatusMail($reservation, 'expired'));

        return true;
    }

    public function expireDue(): void
    {
        Reservasi::query()
            ->where('status', 'pending_payment')
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->pluck('id')
            ->each(fn (int $id) => $this->expireIfDue($id));
    }
}
