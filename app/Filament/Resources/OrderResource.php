<?php

namespace App\Filament\Resources;

use App\Actions\CancelOrderAction;
use App\Enums\OrderStatus;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\RelationManagers\OrderHistoriesRelationManager;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Throwable;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|\UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Đơn hàng';

    protected static ?string $modelLabel = 'Đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'order_number';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()->schema([
                    Section::make('Thông tin đơn hàng')->schema([
                        TextInput::make('order_number')
                            ->label('Mã đơn hàng')
                            ->disabled(),
                        Placeholder::make('status_label')
                            ->label('Trạng thái')
                            ->content(fn (?Order $record) => $record?->status instanceof OrderStatus ? $record->status->label() : ($record?->status ? OrderStatus::tryFrom($record->status)?->label() : 'N/A')),
                        Select::make('payment_method')
                            ->label('Phương thức thanh toán')
                            ->options([
                                'cod' => 'Thanh toán khi nhận hàng (COD)',
                                'banking' => 'Chuyển khoản ngân hàng (VietQR)',
                                'vietqr' => 'VietQR',
                            ])
                            ->disabled(),
                        TextInput::make('payment_status')
                            ->label('Trạng thái thanh toán')
                            ->disabled(),
                        TextInput::make('payment_transaction_id')
                            ->label('Mã giao dịch')
                            ->disabled(),
                        DateTimePicker::make('paid_at')
                            ->label('Thời điểm thanh toán')
                            ->disabled(),
                        DateTimePicker::make('payment_expires_at')
                            ->label('Hạn thanh toán')
                            ->disabled(),
                        TextInput::make('utm_source')
                            ->label('Nguồn UTM')
                            ->disabled(),
                    ])->columns(2),

                    Section::make('Sản phẩm trong đơn')->schema([
                        Repeater::make('items')
                            ->label('Danh sách sản phẩm')
                            ->relationship('items')
                            ->schema([
                                TextInput::make('product_name')
                                    ->label('Tên sản phẩm')
                                    ->disabled(),
                                TextInput::make('variant_name')
                                    ->label('Phân loại')
                                    ->disabled(),
                                TextInput::make('sku')
                                    ->label('SKU')
                                    ->disabled(),
                                TextInput::make('price_at_purchase')
                                    ->label('Đơn giá')
                                    ->numeric()
                                    ->disabled(),
                                TextInput::make('quantity')
                                    ->label('Số lượng')
                                    ->numeric()
                                    ->disabled(),
                            ])
                            ->columns(5)
                            ->disableItemCreation()
                            ->disableItemDeletion()
                            ->disableItemMovement(),
                    ]),
                ])->columnSpan(['lg' => 2]),

                Group::make()->schema([
                    Section::make('Thông tin khách hàng')->schema([
                        TextInput::make('customer_name')
                            ->label('Tên khách hàng')
                            ->disabled(),
                        TextInput::make('phone')
                            ->label('Số điện thoại')
                            ->disabled(),
                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->disabled(),
                        TextInput::make('address')
                            ->label('Địa chỉ')
                            ->disabled(),
                        TextInput::make('city')
                            ->label('Tỉnh / Thành phố')
                            ->disabled(),
                        TextInput::make('district')
                            ->label('Quận / Huyện')
                            ->disabled(),
                        TextInput::make('ward')
                            ->label('Phường / Xã')
                            ->disabled(),
                        Textarea::make('notes')
                            ->label('Ghi chú')
                            ->disabled(),
                    ]),

                    Section::make('Tổng hợp tài chính')->schema([
                        TextInput::make('subtotal')
                            ->label('Tạm tính')
                            ->numeric()
                            ->disabled()
                            ->suffix('₫'),
                        TextInput::make('discount_amount')
                            ->label('Giảm giá')
                            ->numeric()
                            ->disabled()
                            ->suffix('₫'),
                        TextInput::make('shipping_fee')
                            ->label('Phí vận chuyển')
                            ->numeric()
                            ->disabled()
                            ->suffix('₫'),
                        TextInput::make('total_amount')
                            ->label('Tổng thanh toán')
                            ->numeric()
                            ->disabled()
                            ->suffix('₫'),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('Mã đơn hàng')
                    ->searchable(),
                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Số điện thoại')
                    ->searchable(),
                TextColumn::make('total_amount')
                    ->label('Tổng tiền')
                    ->formatStateUsing(fn ($state) => number_format((int) $state, 0, ',', '.').'₫')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('payment_status')
                    ->label('Thanh toán')
                    ->badge()
                    ->formatStateUsing(fn (?string $state, Order $record): string => $record->payment_status_label)
                    ->color(fn (?string $state): string => match ($state) {
                        'paid' => 'success',
                        'failed', 'expired' => 'danger',
                        'refunded' => 'info',
                        default => 'warning',
                    }),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái đơn hàng')
                    ->options(OrderStatus::class),
                SelectFilter::make('payment_status')
                    ->label('Trạng thái thanh toán')
                    ->options([
                        'unpaid' => 'Chưa thanh toán',
                        'paid' => 'Đã thanh toán',
                        'expired' => 'Quá hạn thanh toán',
                        'failed' => 'Thanh toán thất bại',
                        'refunded' => 'Đã hoàn tiền',
                    ]),
            ])
            ->recordActions([
                Action::make('cancel_order')
                    ->label('Huỷ đơn & hoàn kho')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->authorize('update')
                    ->modalHeading('Xác nhận huỷ đơn hàng')
                    ->modalDescription('Bạn có chắc chắn muốn huỷ đơn hàng này? Hệ thống sẽ tự động hoàn trả số lượng tồn kho sản phẩm vào kho hàng.')
                    ->modalSubmitActionLabel('Xác nhận huỷ')
                    ->visible(fn (Order $record): bool => ! ($record->status instanceof OrderStatus ? $record->status : OrderStatus::tryFrom($record->status))?->isTerminal())
                    ->action(function (Order $record) {
                        try {
                            app(CancelOrderAction::class)->execute($record);
                            Notification::make()
                                ->title('Huỷ đơn hàng thành công')
                                ->body('Đơn hàng đã được huỷ và tồn kho đã được hoàn lại.')
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('Không thể huỷ đơn hàng')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                EditAction::make(),
            ])
            ->toolbarActions([
                // Direct bulk deleting is disabled to preserve financial data integrity
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            OrderHistoriesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['order_number', 'customer_name', 'phone', 'email'];
    }
}
