<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Exceptions\CommerceException;
use App\Models\Order;
use App\Services\Payment\Drivers\VietQrPaymentDriver;
use Illuminate\Support\Facades\DB;

class ConfirmOrderPaymentAction
{
    public function __construct(
        protected VietQrPaymentDriver $vietQrDriver
    ) {}

    /**
     * Atomically verify and confirm payment for an order.
     *
     * @throws CommerceException
     */
    public function execute(
        Order $order,
        string $transactionId,
        ?int $paidAmount = null,
        array $payload = [],
        string $source = 'webhook'
    ): Order {
        $transactionId = trim($transactionId);
        if ($transactionId === '') {
            throw new CommerceException('Mã giao dịch thanh toán không hợp lệ.');
        }

        return DB::transaction(function () use ($order, $transactionId, $paidAmount, $payload, $source) {
            $locked = Order::where('id', $order->id)->lockForUpdate()->firstOrFail();

            if ($locked->isPaid()) {
                if ($locked->payment_transaction_id && $locked->payment_transaction_id !== $transactionId) {
                    throw new CommerceException('Đơn hàng đã được thanh toán bằng giao dịch khác.');
                }

                return $locked;
            }

            $duplicateTx = Order::where('payment_transaction_id', $transactionId)
                ->where('id', '!=', $locked->id)
                ->exists();

            if ($duplicateTx) {
                throw new CommerceException('Mã giao dịch đã được sử dụng cho đơn hàng khác.');
            }

            $currentStatus = $locked->status instanceof OrderStatus
                ? $locked->status
                : OrderStatus::tryFrom((string) $locked->status);

            if ($currentStatus === OrderStatus::Cancelled) {
                throw new CommerceException('Không thể xác nhận thanh toán cho đơn hàng đã huỷ.');
            }

            if ($paidAmount !== null && $paidAmount < (int) $locked->total_amount) {
                throw new CommerceException('Số tiền thanh toán nhỏ hơn tổng giá trị đơn hàng.');
            }

            $this->vietQrDriver->markPaid(
                $locked,
                $transactionId,
                array_merge($payload, ['confirmed_via' => $source])
            );

            if ($currentStatus === OrderStatus::Pending) {
                $locked->update(['status' => OrderStatus::Confirmed]);
                $locked->histories()->create([
                    'seller_id' => $locked->seller_id,
                    'user_id' => auth()->id(),
                    'old_status' => OrderStatus::Pending->value,
                    'new_status' => OrderStatus::Confirmed->value,
                    'note' => "Xác nhận thanh toán ({$source}): {$transactionId}",
                ]);
            }

            return $locked->fresh();
        });
    }
}
