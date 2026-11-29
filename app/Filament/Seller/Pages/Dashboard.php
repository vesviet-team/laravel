<?php

namespace App\Filament\Seller\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-home';

    protected static ?string $navigationLabel = 'Tổng quan';

    protected static ?string $title = 'Tổng quan cửa hàng';

    public function getColumns(): int|array
    {
        return 1;
    }
}
