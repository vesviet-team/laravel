<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\DB;

class TopSellingProducts extends BaseWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Top 10 sản phẩm bán chạy')
            ->query(
                OrderItem::query()
                    ->select(
                        DB::raw('MAX(id) as id'),
                        'product_id',
                        'product_name',
                        DB::raw('SUM(quantity) as total_sold'),
                        DB::raw('SUM(quantity * price_at_purchase) as total_revenue')
                    )
                    ->whereHas('order', fn ($q) => $q->where('status', OrderStatus::Delivered->value))
                    ->groupBy('product_id', 'product_name')
                    ->orderByDesc('total_sold')
                    ->orderBy('product_id')
                    ->limit(10)
            )
            ->defaultKeySort(false)
            ->paginated(false)
            ->columns([
                TextColumn::make('product_name')
                    ->label('Sản phẩm')
                    ->searchable(),

                TextColumn::make('total_sold')
                    ->label('Đã bán')
                    ->numeric(),

                TextColumn::make('total_revenue')
                    ->label('Doanh thu')
                    ->formatStateUsing(fn ($state): string => number_format((float) $state, 0, ',', '.').'₫'),
            ]);
    }
}
