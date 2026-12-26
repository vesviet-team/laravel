<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SellerProfileResource\Pages\CreateSellerProfile;
use App\Filament\Resources\SellerProfileResource\Pages\EditSellerProfile;
use App\Filament\Resources\SellerProfileResource\Pages\ListSellerProfiles;
use App\Models\SellerProfile;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SellerProfileResource extends Resource
{
    protected static ?string $model = SellerProfile::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'Cửa hàng (Sellers)';

    protected static ?string $modelLabel = 'Cửa hàng';

    protected static ?string $pluralModelLabel = 'Cửa hàng';

    protected static string|\UnitEnum|null $navigationGroup = 'Sản phẩm & Cửa hàng';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'shop_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required()
                    ->label('Chủ sở hữu'),
                TextInput::make('shop_name')
                    ->required()
                    ->maxLength(255)
                    ->label('Tên Shop'),
                TextInput::make('subdomain')
                    ->required()
                    ->maxLength(63)
                    ->regex('/^[a-z0-9][a-z0-9\-]{0,61}[a-z0-9]$|^[a-z0-9]{1,63}$/')
                    ->unique(table: 'seller_profiles', column: 'subdomain', ignoreRecord: true)
                    ->label('Subdomain (cố định)')
                    ->disabledOn('edit')
                    ->helperText('Subdomain không thể thay đổi sau khi tạo (dùng bởi Spatie tenant resolution).'),
                TextInput::make('shop_slug')
                    ->label('Shop Slug (/shop/{slug})')
                    ->required()
                    ->regex('/^[a-z0-9][a-z0-9\-]{0,61}[a-z0-9]$|^[a-z0-9]{1,63}$/')
                    ->unique(table: 'seller_profiles', column: 'shop_slug', ignoreRecord: true)
                    ->maxLength(63)
                    ->helperText('Admin only. Chỉ a-z, 0-9, dấu gạch nối (-). URL: demo.tanhdev.com/shop/{slug}'),
                TextInput::make('phone')
                    ->tel()
                    ->maxLength(255)
                    ->label('Số điện thoại'),
                TextInput::make('email')
                    ->email()
                    ->maxLength(255)
                    ->label('Email'),
                Select::make('status')
                    ->options([
                        'active' => 'Hoạt động',
                        'pending' => 'Chờ duyệt',
                        'suspended' => 'Đình chỉ',
                    ])
                    ->required()
                    ->default('active')
                    ->label('Trạng thái'),
                Select::make('shipping_type')
                    ->options([
                        'freeship' => 'Miễn phí vận chuyển',
                        'flat_rate' => 'Phí cố định',
                        'carrier' => 'Theo đơn vị vận chuyển',
                    ])
                    ->default('freeship')
                    ->required()
                    ->label('Loại vận chuyển'),
                TextInput::make('shipping_fee')
                    ->numeric()
                    ->default(0)
                    ->label('Phí vận chuyển'),
                Textarea::make('bio')
                    ->columnSpanFull()
                    ->label('Giới thiệu'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')
                    ->searchable()
                    ->label('Chủ sở hữu'),
                TextColumn::make('shop_name')
                    ->searchable()
                    ->label('Tên Shop'),
                TextColumn::make('subdomain')
                    ->searchable()
                    ->label('Subdomain'),
                TextColumn::make('shop_slug')
                    ->searchable()
                    ->label('Shop Slug (/shop/...)')
                    ->copyable()
                    ->copyMessage('Đã sao chép!'),
                TextColumn::make('phone')
                    ->searchable()
                    ->label('Số điện thoại'),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'pending' => 'warning',
                        'suspended' => 'danger',
                        default => 'gray',
                    })
                    ->label('Trạng thái'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Ngày tạo'),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellerProfiles::route('/'),
            'create' => CreateSellerProfile::route('/create'),
            'edit' => EditSellerProfile::route('/{record}/edit'),
        ];
    }
}
