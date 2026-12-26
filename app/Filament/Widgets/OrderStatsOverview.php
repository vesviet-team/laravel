<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OrderStatsOverview extends BaseWidget
{
    use HasWidgetShield;

    protected static ?int $sort = 0;

    protected function getStats(): array
    {
        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();
        $monthStart = now()->startOfMonth();
        $monthEnd = now()->endOfMonth();

        // Revenue: only count terminal delivered orders (actual confirmed revenue).
        $todayRevenue = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('total_amount');

        $monthRevenue = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->sum('total_amount');

        $pendingCount = Order::query()
            ->where('status', OrderStatus::Pending->value)
            ->count();

        $shippingCount = Order::query()
            ->where('status', OrderStatus::Shipped->value)
            ->count();

        return [
            Stat::make('Doanh thu hôm nay', number_format($todayRevenue, 0, ',', '.').'₫')
                ->description('Đơn đã giao thành công')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Doanh thu tháng '.now()->month, number_format($monthRevenue, 0, ',', '.').'₫')
                ->description('Thực thu tháng '.now()->format('m/Y'))
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),

            Stat::make('Đơn chờ xử lý', $pendingCount)
                ->description('Cần xác nhận ngay')
                ->descriptionIcon('heroicon-m-clock')
                ->color('warning'),

            Stat::make('Đang vận chuyển', $shippingCount)
                ->description('Đơn đang trên đường giao')
                ->descriptionIcon('heroicon-m-truck')
                ->color('info'),
        ];
    }
}
