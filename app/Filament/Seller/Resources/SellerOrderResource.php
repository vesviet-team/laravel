<?php

namespace App\Filament\Seller\Resources;

use App\Enums\OrderStatus;
use App\Filament\Seller\Resources\SellerOrderResource\Pages\EditSellerOrder;
use App\Filament\Seller\Resources\SellerOrderResource\Pages\ListSellerOrders;
use App\Filament\Seller\Resources\SellerOrderResource\Pages\ViewSellerOrder;
use App\Models\Order;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Seller Order Resource — read-heavy, status-update-only.
 *
 * Sellers can:
 *   - View all their orders (scoped by TenantSellerScope via BelongsToSeller)
 *   - Update order status within valid state-machine transitions
 *
 * Sellers CANNOT:
 *   - Delete orders (SellerOrderPolicy::deleteAny returns false)
 *   - Create orders (orders come from storefront)
 *   - Access orders belonging to other sellers
 *
 * Authorization: SellerOrderPolicy (registered in AppServiceProvider)
 * ADR-S3 Trust Zone: Standard
 */
class SellerOrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $modelLabel = 'Đơn hàng';

    protected static ?string $pluralModelLabel = 'Đơn hàng';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static string|\UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin đơn hàng')
                    ->schema([
                        TextInput::make('order_number')
                            ->label('Mã đơn hàng')
                            ->disabled(),
                        TextInput::make('customer_name')
                            ->label('Tên khách hàng')
                            ->disabled(),
                        TextInput::make('phone')
                            ->label('Số điện thoại')
                            ->disabled(),
                        Textarea::make('address')
                            ->label('Địa chỉ')
                            ->disabled(),
                    ])->columns(2),

                Section::make('Trạng thái & Xử lý')
                    ->schema([
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options(function (?Order $record) {
                                if (! $record || ! $record->status instanceof OrderStatus) {
                                    // Fallback (create page, or status not cast yet)
                                    return collect(OrderStatus::cases())
                                        ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])
                                        ->all();
                                }

                                // State machine enforcement (BUG-03 fix):
                                // Only allow valid next transitions + current status in the list.
                                $allowed = $record->status->allowedTransitions();

                                $options = collect($allowed)
                                    ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])
                                    ->all();

                                // Prepend current status so the select shows the current state.
                                return [$record->status->value => '✓ '.$record->status->label().' (hiện tại)'] + $options;
                            })
                            ->required()
                            ->helperText('Chỉ có thể chuyển sang trạng thái hợp lệ theo quy trình.'),
                        Textarea::make('notes')
                            ->label('Ghi chú nội bộ')
                            ->helperText('Ghi chú này chỉ hiển thị với seller')
                            ->nullable(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        // Build color mapping from enum for badge display.
        $statusColorFn = fn (string $state): string => OrderStatus::tryFrom($state)?->color() ?? 'gray';

        $statusLabelFn = fn (string $state): string => OrderStatus::tryFrom($state)?->label() ?? $state;

        // Build filter options from enum — DRY, consistent with form.
        $statusFilterOptions = collect(OrderStatus::cases())
            ->mapWithKeys(fn (OrderStatus $s) => [$s->value => $s->label()])
            ->all();

        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->label('Mã đơn hàng')
                    ->searchable()
                    ->sortable()
                    ->copyable(),
                TextColumn::make('customer_name')
                    ->label('Khách hàng')
                    ->searchable(),
                TextColumn::make('phone')
                    ->label('Số điện thoại'),
                TextColumn::make('total_amount')
                    ->label('Tổng tiền')
                    ->money('VND')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color($statusColorFn)
                    ->formatStateUsing($statusLabelFn),
                TextColumn::make('created_at')
                    ->label('Ngày đặt')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options($statusFilterOptions),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            // DeleteBulkAction intentionally removed:
            // - SellerOrderPolicy::deleteAny() returns false
            // - Orders are financial records and must not be destroyed by sellers
            // See SF-01 in implementation plan.
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellerOrders::route('/'),
            'view' => ViewSellerOrder::route('/{record}'),
            'edit' => EditSellerOrder::route('/{record}/edit'),
        ];
    }
}
