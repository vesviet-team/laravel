<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class RevenueChart extends ChartWidget
{
    use HasWidgetShield;

    protected ?string $heading = 'Biểu đồ doanh thu';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public ?string $filter = '30days';

    /** @return array<string, string>|null */
    protected function getFilters(): ?array
    {
        return [
            'today' => 'Hôm nay',
            '7days' => '7 ngày',
            '30days' => '30 ngày',
            '3months' => '3 tháng',
        ];
    }

    protected function getData(): array
    {
        [$startDate, $groupFormat, $labelFormat, $buckets] = match ($this->filter) {
            'today' => [now()->startOfDay(), 'H:00', 'H:i', []],
            '7days' => [
                now()->subDays(6)->startOfDay(),
                'Y-m-d',
                'd/m',
                collect(range(6, 0))->mapWithKeys(fn (int $i) => [now()->subDays($i)->format('Y-m-d') => 0.0])->all(),
            ],
            '3months' => [
                now()->subMonthsNoOverflow(2)->startOfMonth(),
                'Y-m',
                'm/Y',
                collect(range(2, 0))->mapWithKeys(fn (int $i) => [now()->subMonthsNoOverflow($i)->format('Y-m') => 0.0])->all(),
            ],
            default => [
                now()->subDays(29)->startOfDay(),
                'Y-m-d',
                'd/m',
                collect(range(29, 0))->mapWithKeys(fn (int $i) => [now()->subDays($i)->format('Y-m-d') => 0.0])->all(),
            ],
        };

        $rows = Order::query()
            ->where('status', OrderStatus::Delivered->value)
            ->where('created_at', '>=', $startDate)
            ->toBase()
            ->select(['created_at', 'total_amount'])
            ->orderBy('created_at')
            ->get();

        foreach ($rows as $row) {
            $period = Carbon::parse($row->created_at)->format($groupFormat);
            $buckets[$period] = ($buckets[$period] ?? 0.0) + (float) $row->total_amount;
        }

        $labels = [];
        $data = [];

        foreach ($buckets as $period => $amount) {
            $dt = Carbon::createFromFormat('!'.$groupFormat, $period);
            $labels[] = $dt ? $dt->format($labelFormat) : $period;
            $data[] = $amount;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Doanh thu (₫)',
                    'data' => $data,
                    'fill' => 'start',
                    'backgroundColor' => 'rgba(59, 130, 246, 0.15)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'tension' => 0.4,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
