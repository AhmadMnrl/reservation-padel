<?php

namespace App\Http\Controllers;

use App\Models\Reservasi;
use App\Services\Payment\MidtransService;
use App\Services\Payment\PaymentStatusUpdater;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, PaymentStatusUpdater $statusUpdater): JsonResponse
    {
        $notification = $request->all();
        abort_unless($midtrans->verifyNotification($notification), 403, 'Invalid payment signature.');
        $orderId = (string) ($notification['order_id'] ?? '');
        $reservasiId = (int) explode('-', $orderId)[0];
        $reservasi = Reservasi::with(['pembayaran', 'user'])->findOrFail($reservasiId);
        abort_unless($midtrans->matchesLocalPayment($notification, $reservasi), 422, 'Payment does not match local transaction.');

        $statusUpdater->apply($reservasi, $notification);

        return response()->json(['ok' => true]);
    }
}
