<?php

namespace App\Filament\Seller\Resources;

use App\Filament\Seller\Resources\SimpleProductResource\Pages\CreateSimpleProduct;
use App\Filament\Seller\Resources\SimpleProductResource\Pages\EditSimpleProduct;
use App\Filament\Seller\Resources\SimpleProductResource\Pages\ListSimpleProducts;
use App\Models\Product;
use App\Policies\SellerProductPolicy;
use App\Services\AiCopywriterService;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * Simple Product Resource for the Seller Panel.
 *
 * Authorization: SellerProductPolicy (registered in AppServiceProvider via Gate::policy)
 * Tenant Scoping: TenantSellerScope applied globally via BelongsToSeller trait,
 *   plus explicit getEloquentQuery() override for defense-in-depth (SF-10).
 *
 * ADR-S3 Trust Zone: Standard
 */
class SimpleProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $modelLabel = 'Sản phẩm';

    protected static ?string $pluralModelLabel = 'Sản phẩm';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Sản phẩm';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông tin cơ bản')
                    ->schema([
                        TextInput::make('name')
                            ->label('Tên sản phẩm')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, $state, Set $set) {
                                if ($operation === 'create') {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('Đường dẫn (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                Product::class,
                                'slug',
                                ignoreRecord: true
                            ),

                        FileUpload::make('image_path')
                            ->label('Ảnh sản phẩm')
                            ->image()
                            ->imageResizeMode('cover')
                            ->imageResizeTargetWidth('1200')
                            ->imageResizeTargetHeight('1200')
                            ->directory(fn () => 'sellers/'.(Filament::getTenant()?->id ?? 'default').'/products')
                            ->visibility('public'),

                        RichEditor::make('description')
                            ->label('Mô tả sản phẩm')
                            ->hintAction(
                                Action::make('ai_copywriter')
                                    ->label('✨ AI Viết hộ')
                                    ->icon('heroicon-o-sparkles')
                                    ->action(function (Set $set, Get $get) {
                                        $productName = $get('name');
                                        if (! $productName) {
                                            return;
                                        }

                                        $service = app(AiCopywriterService::class);
                                        $set('description', $service->generateProductDescription($productName));
                                    })
                            ),
                    ]),

                Section::make('Giá & Kho')
                    ->schema([
                        TextInput::make('price')
                            ->label('Giá bán (VND)')
                            ->numeric()
                            ->required(),

                        TextInput::make('compare_at_price')
                            ->label('Giá gốc gạch ngang (VND)')
                            ->numeric(),

                        TextInput::make('stock')
                            ->label('Số lượng có sẵn')
                            ->numeric()
                            ->default(100)
                            ->required(),
                    ]),

                Section::make('Hiển thị & Trạng thái')
                    ->schema([
                        Toggle::make('is_visible')
                            ->label('Hiển thị trên trang bán hàng')
                            ->helperText('Tắt để ẩn sản phẩm khỏi trang của bạn')
                            ->default(true),

                        Select::make('status')
                            ->label('Trạng thái')
                            ->options([
                                'draft' => 'Bản nháp',
                                'published' => 'Đã xuất bản',
                                'archived' => 'Đã lưu trữ',
                            ])
                            ->default('published')
                            ->required(),

                        Toggle::make('is_purchasable')
                            ->label('Cho phép mua hàng')
                            ->default(true),

                        Toggle::make('is_featured')
                            ->label('Sản phẩm nổi bật')
                            ->default(false),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Hình ảnh')
                    ->square(),
                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Giá bán')
                    ->money('VND')
                    ->sortable(),
                TextColumn::make('stock')
                    ->label('Kho')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'published' => 'success',
                        'archived' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'draft' => 'Bản nháp',
                        'published' => 'Đã xuất bản',
                        'archived' => 'Đã lưu trữ',
                        default => $state,
                    }),
                ToggleColumn::make('is_visible')
                    ->label('Hiển thị'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'draft' => 'Bản nháp',
                        'published' => 'Đã xuất bản',
                        'archived' => 'Đã lưu trữ',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Explicitly scope the resource query to the current Filament tenant.
     *
     * Defense-in-depth (SF-10): TenantSellerScope already filters by seller_id
     * when a Spatie Tenant is current, but this override ensures that even if
     * the global scope is bypassed or no tenant is set, the resource never leaks
     * cross-seller product data.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $tenantId = Filament::getTenant()?->id;

        if ($tenantId !== null) {
            $query->where('seller_id', $tenantId);
        } else {
            // No active tenant — return empty result set rather than leaking all products.
            $query->whereRaw('1 = 0');
        }

        return $query;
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
            'index' => ListSimpleProducts::route('/'),
            'create' => CreateSimpleProduct::route('/create'),
            'edit' => EditSimpleProduct::route('/{record}/edit'),
        ];
    }
}
