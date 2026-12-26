<?php

namespace App\Filament\Exports;

use App\Models\NewsletterSubscriber;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class NewsletterSubscriberExporter extends Exporter
{
    protected static ?string $model = NewsletterSubscriber::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('ID'),
            ExportColumn::make('email')->label('Email'),
            ExportColumn::make('ip_address')->label('Địa chỉ IP'),
            ExportColumn::make('subscribed_at')->label('Thời gian đăng ký'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Đã xuất '.number_format($export->successful_rows).' người đăng ký nhận tin.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' Có '.number_format($failedRowsCount).' dòng thất bại.';
        }

        return $body;
    }
}
