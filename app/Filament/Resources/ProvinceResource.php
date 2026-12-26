<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProvinceResource\Pages\ListProvinces;
use App\Models\Province;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProvinceResource extends Resource
{
    protected static ?string $model = Province::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static string|\UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Tỉnh / Thành phố';

    protected static ?string $modelLabel = 'Tỉnh / Thành phố';

    protected static ?string $pluralModelLabel = 'Tỉnh / Thành phố';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->label('Tên tỉnh / thành phố'),
                TextInput::make('code')->label('Mã tỉnh'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Tên tỉnh / thành phố')->searchable(),
                TextColumn::make('code')->label('Mã tỉnh')->searchable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                //
            ])
            ->toolbarActions([
                //
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProvinces::route('/'),
        ];
    }
}
