<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Actions\ConfirmOrderPaymentAction;
use App\Actions\UpdateOrderStatusAction;
use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Throwable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    protected function getFormActions(): array
    {
        return [];
    }

    protected function currentOrderStatus(): ?OrderStatus
    {
        return $this->record->status instanceof OrderStatus
            ? $this->record->status
            : OrderStatus::tryFrom((string) $this->record->status);
    }

    protected function canUpdateOrder(): bool
    {
        return auth()->user()?->can('update', $this->record) ?? false;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('invoice_pdf')
                ->label('In hóa đơn PDF')
                ->icon('heroicon-o-printer')
                ->color('gray')
                ->authorize(fn (): bool => auth()->user()?->can('view', $this->record) ?? false)
                ->url(fn (): string => route('admin.orders.pdf', $this->record))
                ->openUrlInNewTab(),

            Action::make('mark_paid')
                ->label('Xác nhận đã thanh toán')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->schema([
                    TextInput::make('transaction_id')
                        ->label('Mã giao dịch ngân hàng')
                        ->required()
                        ->default(fn () => 'MANUAL-'.now()->format('YmdHis')),
                ])
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->record->payment_method !== 'cod'
                    && ! $this->record->isPaid()
                    && ! ($this->currentOrderStatus()?->isTerminal() ?? false))
                ->action(function (array $data) {
                    try {
                        app(ConfirmOrderPaymentAction::class)->execute(
                            order: $this->record,
                            transactionId: $data['transaction_id'],
                            source: 'admin'
                        );
                        $this->record->refresh();
                        $this->refreshFormData([
                            'status_label',
                            'payment_status',
                            'payment_transaction_id',
                            'paid_at',
                        ]);
                        Notification::make()
                            ->title('Đã xác nhận thanh toán')
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        Notification::make()
                            ->title('Không thể xác nhận thanh toán')
                            ->body($e->getMessage())
                            ->danger()
                            ->send();
                    }
                }),

            Action::make('confirm_order')
                ->label('Xác nhận đơn')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->currentOrderStatus() === OrderStatus::Pending)
                ->action(fn () => $this->updateStatus(OrderStatus::Confirmed)),

            Action::make('process_order')
                ->label('Đóng gói')
                ->icon('heroicon-o-cube')
                ->color('info')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->currentOrderStatus() === OrderStatus::Confirmed)
                ->action(fn () => $this->updateStatus(OrderStatus::Processing)),

            Action::make('ship_order')
                ->label('Giao hàng')
                ->icon('heroicon-o-truck')
                ->color('warning')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->schema([
                    TextInput::make('waybill_id')
                        ->label('Mã vận đơn')
                        ->required(),
                ])
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->currentOrderStatus() === OrderStatus::Processing)
                ->action(function (array $data) {
                    $this->updateStatus(
                        OrderStatus::Shipped,
                        'Mã vận đơn: '.$data['waybill_id'],
                        $data['waybill_id']
                    );
                }),

            Action::make('deliver_order')
                ->label('Đã giao thành công')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->currentOrderStatus() === OrderStatus::Shipped)
                ->action(fn () => $this->updateStatus(OrderStatus::Delivered)),

            Action::make('cancel_order')
                ->label('Huỷ đơn & hoàn kho')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->authorize(fn (): bool => $this->canUpdateOrder())
                ->schema([
                    Textarea::make('cancel_reason')
                        ->label('Lý do huỷ')
                        ->required(),
                ])
                ->requiresConfirmation()
                ->visible(fn (): bool => ! ($this->currentOrderStatus()?->isTerminal() ?? false))
                ->action(fn (array $data) => $this->updateStatus(OrderStatus::Cancelled, $data['cancel_reason'])),
        ];
    }

    protected function updateStatus(OrderStatus $newStatus, ?string $note = null, ?string $waybillId = null): void
    {
        try {
            app(UpdateOrderStatusAction::class)->execute($this->record, $newStatus, $note, $waybillId);
            $this->record->refresh();
            $this->refreshFormData(['status_label']);
            Notification::make()
                ->title('Chuyển trạng thái thành công')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()
                ->title('Không thể thao tác')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
