<?php

namespace App\Services\Payment;

use App\Mail\PaymentSuccessMail;
use App\Mail\ReservationStatusMail;
use App\Models\Pembayaran;
use App\Models\Reservasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class PaymentStatusUpdater
{
    public function apply(Reservasi $reservasi, array $transaction): void
    {
        $expiredReservation = null;

        DB::transaction(function () use ($reservasi, $transaction, &$expiredReservation): void {
            $lockedReservation = Reservasi::query()
                ->with(['user', 'lapangan'])
                ->whereKey($reservasi->id)
                ->lockForUpdate()
                ->firstOrFail();
            $payment = Pembayaran::query()
                ->where('reservasi_id', $lockedReservation->id)
                ->lockForUpdate()
                ->firstOrFail();
            $status = strtolower((string) ($transaction['transaction_status'] ?? ''));

            if ($status === 'settlement' || ($status === 'capture' && ($transaction['fraud_status'] ?? '') === 'accept')) {
                $deadlinePassed = $lockedReservation->status === 'pending_payment'
                    && (! $lockedReservation->expires_at || ! $lockedReservation->expires_at->isFuture());
                $reservationCanProceed = ! $deadlinePassed
                    && ! in_array($lockedReservation->status, ['expired', 'dibatalkan'], true);
                $paymentWasPaid = $payment->status === 'paid';

                if (! $paymentWasPaid) {
                    $payment->update([
                        'status' => 'paid',
                        'paid_at' => now(),
                        'payment_method' => $transaction['payment_type'] ?? null,
                        'payment_gateway_id' => $transaction['transaction_id'] ?? $payment->payment_gateway_id,
                    ]);
                    if ($reservationCanProceed) {
                        DB::afterCommit(fn () => Mail::to($lockedReservation->user)->queue(new PaymentSuccessMail($lockedReservation->fresh(['lapangan', 'user']))));
                    }
                }

                if ($deadlinePassed) {
                    $lockedReservation->update(['status' => 'expired']);
                    $expiredReservation = $lockedReservation->fresh(['user', 'lapangan', 'pembayaran']);
                } elseif (in_array($lockedReservation->status, ['pending_payment', 'menunggu_persetujuan'], true)) {
                    $lockedReservation->update(['status' => 'menunggu_persetujuan']);
                } elseif ($lockedReservation->status === 'expired' && ! $paymentWasPaid) {
                    $expiredReservation = $lockedReservation->fresh(['user', 'lapangan', 'pembayaran']);
                }

                if (! $reservationCanProceed) {
                    Log::warning('Midtrans confirmed payment for an inactive reservation; manual reconciliation is required.', [
                        'reservation_id' => $lockedReservation->id,
                        'payment_gateway_id' => $transaction['transaction_id'] ?? null,
                    ]);
                }
            } elseif (in_array($status, ['expire', 'cancel', 'deny'], true) && $payment->status !== 'paid') {
                $wasExpired = $lockedReservation->status === 'expired';
                $payment->update([
                    'status' => $status === 'expire' ? 'expired' : 'failed',
                    'payment_gateway_id' => $transaction['transaction_id'] ?? $payment->payment_gateway_id,
                ]);
                $lockedReservation->update(['status' => $status === 'expire' ? 'expired' : 'dibatalkan']);

                if ($status === 'expire' && ! $wasExpired) {
                    $expiredReservation = $lockedReservation->fresh(['user', 'lapangan', 'pembayaran']);
                }
            } elseif (in_array($status, ['refund', 'partial_refund'], true)) {
                $payment->update([
                    'status' => 'refunded',
                    'payment_gateway_id' => $transaction['transaction_id'] ?? $payment->payment_gateway_id,
                ]);
            }
        });

        if ($expiredReservation) {
            Mail::to($expiredReservation->user)
                ->queue(new ReservationStatusMail($expiredReservation, 'expired'));
        }
    }
}
