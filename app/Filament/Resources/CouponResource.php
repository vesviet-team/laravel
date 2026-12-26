<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CouponResource\Pages\CreateCoupon;
use App\Filament\Resources\CouponResource\Pages\EditCoupon;
use App\Filament\Resources\CouponResource\Pages\ListCoupons;
use App\Models\Coupon;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-ticket';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Mã giảm giá';

    protected static ?string $modelLabel = 'Mã giảm giá';

    protected static ?string $pluralModelLabel = 'Mã giảm giá';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'code';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')->label('Mã giảm giá')->required()->maxLength(50)->unique(ignoreRecord: true),
                Select::make('type')
                    ->label('Loại giảm giá')
                    ->options([
                        'percentage' => 'Phần trăm (%)',
                        'fixed' => 'Số tiền cố định (₫)',
                    ])
                    ->required()
                    ->live()
                    ->default('fixed'),
                TextInput::make('value')
                    ->label('Giá trị giảm')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(fn (Get $get): ?int => $get('type') === 'percentage' ? 100 : null)
                    ->suffix(fn (Get $get): string => $get('type') === 'percentage' ? '%' : '₫'),
                TextInput::make('min_order_amount')->label('Đơn tối thiểu')->numeric()->minValue(0)->default(0)->suffix('₫'),
                TextInput::make('usage_limit')->label('Giới hạn lượt dùng')->numeric()->minValue(1),
                TextInput::make('used_count')->label('Đã dùng')->numeric()->default(0)->disabled()->dehydrated(false),
                DateTimePicker::make('expires_at')->label('Hạn sử dụng'),
                Toggle::make('is_active')->label('Kích hoạt')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')->label('Mã giảm giá')->searchable()->copyable(),
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'percentage' ? 'Phần trăm' : 'Tiền mặt'),
                TextColumn::make('value')
                    ->label('Giá trị')
                    ->formatStateUsing(fn ($state, Coupon $record): string => $record->type === 'percentage'
                        ? rtrim(rtrim(number_format((float) $state, 2, '.', ''), '0'), '.').'%'
                        : number_format((float) $state, 0, ',', '.').'₫'),
                TextColumn::make('usage_limit')->label('Giới hạn')->numeric()->placeholder('∞'),
                TextColumn::make('used_count')->label('Đã dùng')->numeric(),
                IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
                TextColumn::make('expires_at')->label('Hết hạn')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Trạng thái kích hoạt'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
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
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
