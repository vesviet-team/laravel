<?php

namespace App\Filament\Resources\OrderResource\RelationManagers;

use App\Enums\OrderStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class OrderHistoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'histories';

    protected static ?string $title = 'Lịch sử thay đổi trạng thái';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clock';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Not editable
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('new_status')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Thời gian')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('old_status')
                    ->label('Trạng thái cũ')
                    ->badge()
                    ->formatStateUsing(fn (?OrderStatus $state): string => $state ? $state->label() : 'N/A')
                    ->color(fn (?OrderStatus $state): ?string => $state?->color()),
                TextColumn::make('new_status')
                    ->label('Trạng thái mới')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state): string => $state->label())
                    ->color(fn (OrderStatus $state): string => $state->color()),
                TextColumn::make('user.name')
                    ->label('Người thực hiện')
                    ->default('Hệ thống'),
                TextColumn::make('note')
                    ->label('Ghi chú')
                    ->wrap(),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                // Read-only
            ])
            ->recordActions([
                // Read-only
            ])
            ->toolbarActions([
                // Read-only
            ])
            ->defaultSort('created_at', 'desc');
    }
}
