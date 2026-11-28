<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Events\OrderCancelled;
use App\Models\Order;
use App\Services\InventoryService;
use Exception;
use Illuminate\Support\Facades\DB;

class CancelOrderAction
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Cancel an order and restore stock.
     *
     * @throws Exception
     */
    public function execute(
        Order $order,
        ?string $note = null,
        bool $markPaymentExpired = false,
        bool $recordHistory = false
    ): bool {
        $currentStatus = $order->status instanceof OrderStatus ? $order->status : OrderStatus::tryFrom($order->status);

        if ($currentStatus === OrderStatus::Cancelled) {
            throw new Exception('Đơn hàng đã ở trạng thái đã huỷ.');
        }

        if (in_array($currentStatus, [OrderStatus::Shipped, OrderStatus::Delivered])) {
            throw new Exception('Không thể huỷ đơn hàng đang giao hoặc đã giao.');
        }

        DB::transaction(function () use ($order, $currentStatus, $note, $markPaymentExpired, $recordHistory) {
            $updates = ['status' => OrderStatus::Cancelled];
            if ($markPaymentExpired) {
                $updates['payment_status'] = 'expired';
            }

            $order->update($updates);
            $order->loadMissing('items');

            // Restore inventory atomically inside the same transaction
            $this->inventoryService->restoreStock($order);

            if ($recordHistory) {
                $order->histories()->create([
                    'seller_id' => $order->seller_id,
                    'user_id' => auth()->id(),
                    'old_status' => $currentStatus?->value,
                    'new_status' => OrderStatus::Cancelled->value,
                    'note' => $note,
                ]);
            }
        });

        OrderCancelled::dispatch($order);

        return true;
    }
}
