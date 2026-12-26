<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ReferralsRelationManager extends RelationManager
{
    protected static string $relationship = 'referrals';

    protected static ?string $title = 'Giới Thiệu';

    protected static ?string $modelLabel = 'người được giới thiệu';

    protected static ?string $pluralModelLabel = 'người được giới thiệu';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label('Tên')
                ->disabled(),

            TextInput::make('email')
                ->label('Email')
                ->disabled(),

            TextInput::make('phone')
                ->label('Điện thoại')
                ->disabled(),

            TextInput::make('referral_code')
                ->label('Mã giới thiệu của họ')
                ->disabled(),

            TextInput::make('loyalty_points')
                ->label('Điểm thưởng')
                ->disabled()
                ->numeric(),

            DateTimePicker::make('created_at')
                ->label('Ngày tham gia')
                ->disabled(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount('orders'))
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Tên')
                    ->searchable(),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable(),

                TextColumn::make('referral_code')
                    ->label('Mã giới thiệu')
                    ->copyable()
                    ->copyMessage('Đã sao chép mã')
                    ->placeholder('—'),

                TextColumn::make('loyalty_points')
                    ->label('Điểm thưởng')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => number_format((int) $state).'đ')
                    ->sortable(),

                TextColumn::make('orders_count')
                    ->label('Số đơn hàng')
                    ->numeric()
                    ->sortable()
                    ->default(0),

                TextColumn::make('created_at')
                    ->label('Ngày tham gia')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Filter::make('has_orders')
                    ->label('Đã đặt hàng')
                    ->query(fn ($query) => $query->whereHas('orders', fn ($q) => $q->whereIn('status', ['confirmed', 'processing', 'shipped', 'delivered']))),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }

    public function isReadOnly(): bool
    {
        return true;
    }
}
