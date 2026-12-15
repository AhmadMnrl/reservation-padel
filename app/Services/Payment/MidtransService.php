<?php

namespace App\Services\Payment;

use App\Models\Reservasi;
use Midtrans\Config;
use Midtrans\Notification;
use Midtrans\Snap;
use Midtrans\Transaction as MidtransTransaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = (string) config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createSnapToken(Reservasi $reservasi): string
    {
        return Snap::getSnapToken([
            'transaction_details' => ['order_id' => $reservasi->id . '-' . now()->timestamp, 'gross_amount' => (int) $reservasi->total_harga],
            'customer_details' => ['first_name' => $reservasi->user->nama, 'email' => $reservasi->user->email],
            'item_details' => [['id' => (string) $reservasi->lapangan_id, 'price' => (int) $reservasi->total_harga, 'quantity' => 1, 'name' => $reservasi->lapangan->nama]],
            'expiry' => [
                'start_time' => $reservasi->created_at->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => max(1, (int) ceil($reservasi->created_at->diffInSeconds($reservasi->expires_at) / 60)),
            ],
        ]);
    }

    public function verifyNotification(array $payload): bool
    {
        $signature = hash('sha512', ($payload['order_id'] ?? '') . ($payload['status_code'] ?? '') . ($payload['gross_amount'] ?? '') . config('services.midtrans.server_key'));
        return hash_equals($signature, (string) ($payload['signature_key'] ?? ''));
    }

    public function transactionStatus(string $transactionId): array
    {
        return (array) MidtransTransaction::status($transactionId);
    }

    public function matchesLocalPayment(array $payload, Reservasi $reservasi): bool
    {
        $parts = explode('-', (string) ($payload['order_id'] ?? ''), 2);
        return (int) ($parts[0] ?? 0) === $reservasi->id
            && (int) ($payload['gross_amount'] ?? -1) === (int) $reservasi->pembayaran->amount;
    }
}
