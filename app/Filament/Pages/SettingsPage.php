<?php

namespace App\Filament\Pages;

use App\Settings\GeneralSettings;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage as BaseSettingsPage;
use Filament\Schemas\Schema;

class SettingsPage extends BaseSettingsPage
{
    use HasPageShield;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string|\UnitEnum|null $navigationGroup = 'Hệ thống';

    protected static ?string $navigationLabel = 'Cài đặt hệ thống';

    protected static ?string $title = 'Cài đặt hệ thống';

    protected static ?int $navigationSort = 10;

    protected static string $settings = GeneralSettings::class;

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('site_name')
                    ->label('Tên website')
                    ->required(),
                Textarea::make('site_description')
                    ->label('Mô tả website')
                    ->required(),
                TextInput::make('contact_email')
                    ->label('Email liên hệ')
                    ->email()
                    ->required(),
                TextInput::make('contact_phone')
                    ->label('Số điện thoại liên hệ')
                    ->required(),
                TextInput::make('facebook_link')
                    ->label('Liên kết Facebook')
                    ->url(),
                TextInput::make('zalo_link')
                    ->label('Liên kết Zalo')
                    ->url(),
            ]);
    }
}
