<?php

namespace App\Services\Booking;

use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Support\Facades\DB;

class ExpirePendingReservation
{
    public function expireIfDue(int $reservationId): bool
    {
        return DB::transaction(function () use ($reservationId): bool {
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
                return false;
            }

            $payment = Pembayaran::query()
                ->where('reservasi_id', $reservation->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($payment->status !== 'pending') {
                return false;
            }

            $payment->update(['status' => 'expired']);
            $reservation->update(['status' => 'expired']);

            return true;
        });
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
