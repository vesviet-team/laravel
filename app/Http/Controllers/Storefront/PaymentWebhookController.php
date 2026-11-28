<?php

namespace App\Http\Controllers\Storefront;

use App\Actions\ConfirmOrderPaymentAction;
use App\Exceptions\CommerceException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\Payment\Drivers\VietQrPaymentDriver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController extends Controller
{
    public function vietqr(
        Request $request,
        VietQrPaymentDriver $driver,
        ConfirmOrderPaymentAction $confirmAction
    ): JsonResponse {
        $payload = $request->all();

        if ($request->hasHeader('X-Signature') && ! isset($payload['x-signature'])) {
            $payload['x-signature'] = $request->header('X-Signature');
        }

        if ($request->bearerToken() && empty($payload['token'])) {
            $payload['token'] = $request->bearerToken();
        }

        if (! $driver->verifyCallback($payload)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }

        $orderNumber = $payload['order_number'] ?? null;
        if (empty($orderNumber)) {
            $description = (string) ($payload['description'] ?? $payload['content'] ?? '');
            if (preg_match('/\bORD-[A-Z0-9-]+\b/i', $description, $matches)) {
                $orderNumber = $matches[0];
            }
        }

        $transactionId = (string) ($payload['transaction_id'] ?? $payload['reference'] ?? '');
        $amount = isset($payload['amount']) ? (int) $payload['amount'] : null;

        if (empty($orderNumber) || trim($transactionId) === '') {
            return response()->json(['message' => 'Missing order_number or transaction_id'], 422);
        }

        $order = Order::where('order_number', strtoupper(trim((string) $orderNumber)))->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        try {
            $confirmed = $confirmAction->execute(
                order: $order,
                transactionId: $transactionId,
                paidAmount: $amount,
                payload: $payload,
                source: 'webhook'
            );
        } catch (CommerceException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'status' => 'ok',
            'order_number' => $confirmed->order_number,
            'payment_status' => $confirmed->payment_status,
        ]);
    }
}
