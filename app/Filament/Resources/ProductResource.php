<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProductResource\Pages\CreateProduct;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';

    protected static string|\UnitEnum|null $navigationGroup = 'Sản phẩm & Cửa hàng';

    protected static ?string $navigationLabel = 'Sản phẩm';

    protected static ?string $modelLabel = 'Sản phẩm';

    protected static ?string $pluralModelLabel = 'Sản phẩm';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()->schema([
                    Section::make('Thông tin sản phẩm')->schema([
                        TextInput::make('name')
                            ->label('Tên sản phẩm')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Đường dẫn (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        TextInput::make('sku')
                            ->label('SKU')
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        MarkdownEditor::make('description')
                            ->label('Mô tả sản phẩm')
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'strike',
                                'link',
                                'bulletList',
                                'orderedList',
                                'codeBlock',
                                'blockquote',
                            ]),
                    ])->columns(2),

                    Section::make('Giá bán & Tồn kho')->schema([
                        TextInput::make('price')
                            ->label('Giá bán')
                            ->numeric()
                            ->required()
                            ->prefix('₫')
                            ->minValue(0)
                            ->step(100),
                        TextInput::make('compare_at_price')
                            ->label('Giá gốc (để hiển thị giảm giá)')
                            ->numeric()
                            ->prefix('₫')
                            ->minValue(0)
                            ->step(100)
                            ->helperText('Điền giá gốc nếu sản phẩm đang giảm giá.'),
                        TextInput::make('stock')
                            ->label('Tồn kho')
                            ->numeric()
                            ->required()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('low_stock_threshold')
                            ->label('Ngưỡng cảnh báo hết hàng')
                            ->numeric()
                            ->default(5)
                            ->minValue(1)
                            ->helperText('Hệ thống sẽ cảnh báo khi tồn kho dưới ngưỡng này.'),
                    ])->columns(4),

                    Section::make('Kích thước & Vận chuyển')->schema([
                        TextInput::make('weight')
                            ->label('Trọng lượng (gram)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->helperText('Dùng cho tính phí ship. 0 = tự động dùng 1000g.'),
                        TextInput::make('length')
                            ->label('Dài (cm)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('width')
                            ->label('Rộng (cm)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        TextInput::make('height')
                            ->label('Cao (cm)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                    ])->columns(4),

                    Section::make('Hình ảnh sản phẩm')->schema([
                        SchemaView::make('filament.products.external-media-preview')
                            ->visible(function (?Product $record): bool {
                                if (! $record) {
                                    return false;
                                }

                                $isExternal = fn ($value): bool => is_string($value)
                                    && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://') || str_starts_with($value, '//'));

                                if ($isExternal($record->image_path)) {
                                    return true;
                                }

                                $gallery = is_array($record->attributes_json['gallery'] ?? null) ? $record->attributes_json['gallery'] : [];

                                foreach ($gallery as $item) {
                                    if ($isExternal($item)) {
                                        return true;
                                    }
                                }

                                return false;
                            })
                            ->columnSpanFull(),

                        FileUpload::make('image_path')
                            ->label('Ảnh đại diện (Thumbnail / Main Image)')
                            ->image()
                            ->disk('public')
                            ->directory('products')
                            ->visibility('public')
                            ->imageEditor()
                            ->openable()
                            ->downloadable()
                            ->previewable(true)
                            ->maxSize(10240)
                            ->columnSpanFull()
                            ->helperText('Ảnh đại diện chính của sản phẩm.'),

                        FileUpload::make('attributes_json.gallery')
                            ->label('Bộ sưu tập ảnh (Gallery Images)')
                            ->multiple()
                            ->reorderable()
                            ->image()
                            ->disk('public')
                            ->directory('products/gallery')
                            ->visibility('public')
                            ->imageEditor()
                            ->openable()
                            ->downloadable()
                            ->previewable(true)
                            ->panelLayout('grid')
                            ->maxSize(10240)
                            ->columnSpanFull()
                            ->helperText('Tải lên nhiều góc ảnh để hiển thị dải thumbnail trên trang chi tiết sản phẩm.'),
                    ]),

                    Section::make('Biến thể sản phẩm')->schema([
                        Repeater::make('variants')
                            ->label('Danh sách biến thể')
                            ->relationship('variants')
                            ->schema([
                                TextInput::make('name')->label('Tên biến thể')->required(),
                                TextInput::make('sku')->label('SKU')->unique(ignoreRecord: true),
                                TextInput::make('barcode')->label('Barcode (EAN/UPC)')->maxLength(50),
                                TextInput::make('price')->label('Giá bán')->numeric()->required()->prefix('₫')->minValue(0),
                                TextInput::make('compare_at_price')->label('Giá gốc')->numeric()->prefix('₫')->minValue(0),
                                TextInput::make('stock')->label('Tồn kho')->numeric()->required()->default(0)->minValue(0),
                                TextInput::make('low_stock_threshold')->label('Ngưỡng cảnh báo')->numeric()->default(5)->minValue(1),
                                TextInput::make('position')->label('Thứ tự hiển thị')->numeric()->default(0)->minValue(0),
                                Toggle::make('is_active')->label('Hoạt động')->default(true),
                                Toggle::make('is_purchasable')->label('Có thể mua')->default(true),
                                KeyValue::make('option_values')
                                    ->label('Giá trị tùy chọn')
                                    ->keyLabel('Thuộc tính')
                                    ->valueLabel('Giá trị')
                                    ->addActionLabel('Thêm thuộc tính'),
                                KeyValue::make('attributes_json')
                                    ->label('Thuộc tính bổ sung')
                                    ->formatStateUsing(function ($state) {
                                        if (! is_array($state)) {
                                            return $state;
                                        }

                                        return array_map(fn ($val) => is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : (string) $val, $state);
                                    })
                                    ->mutateDehydratedStateUsing(function ($state) {
                                        if (! is_array($state)) {
                                            return $state;
                                        }

                                        return array_map(function ($val) {
                                            if (is_string($val)) {
                                                $decoded = json_decode($val, true);
                                                if (json_last_error() === JSON_ERROR_NONE && (is_array($decoded) || is_object($decoded))) {
                                                    return $decoded;
                                                }
                                            }

                                            return $val;
                                        }, $state);
                                    }),
                            ])
                            ->columns(3)
                            ->defaultItems(0)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => $state['name'] ?? null),
                    ]),

                    Section::make('Thẻ & Thuộc tính')->schema([
                        TagsInput::make('tags')
                            ->label('Thẻ (Tags)')
                            ->placeholder('Nhấn Enter để thêm tag')
                            ->columnSpanFull()
                            ->helperText('Các tag dùng cho bộ lọc mặt (faceted navigation) trên catalog.'),
                        KeyValue::make('technical_attributes')
                            ->label('Thuộc tính kỹ thuật (JSON)')
                            ->keyLabel('Tên thuộc tính')
                            ->valueLabel('Giá trị')
                            ->addActionLabel('Thêm thuộc tính')
                            ->columnSpanFull()
                            ->helperText('VD: material: "Oak", finish: "Natural oil", load_capacity: "120kg".'),
                    ]),
                ])->columnSpan(['lg' => 2]),

                Group::make()->schema([
                    Section::make('Trạng thái & Danh mục')->schema([
                        Select::make('status')
                            ->label('Trạng thái')
                            ->options([
                                'published' => 'Đã xuất bản',
                                'draft' => 'Bản nháp',
                                'archived' => 'Lưu trữ',
                            ])
                            ->required()
                            ->default('published'),
                        Toggle::make('is_featured')
                            ->label('Sản phẩm nổi bật')
                            ->helperText('Hiển thị trên trang chủ')
                            ->default(false),
                        Toggle::make('is_visible')
                            ->label('Hiển thị trong catalog')
                            ->default(true)
                            ->helperText('Tắt để ẩn khỏi catalog nhưng vẫn truy cập được qua link trực tiếp.'),
                        Toggle::make('is_purchasable')
                            ->label('Cho phép mua')
                            ->default(true)
                            ->helperText('Tắt để hiển thị nhưng không cho thêm vào giỏ hàng.'),
                        Select::make('category_id')
                            ->label('Danh mục')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label('Tên danh mục')->required(),
                                TextInput::make('slug')->label('Slug')->required()->unique(),
                                Select::make('parent_id')
                                    ->label('Danh mục cha')
                                    ->relationship('parent', 'name')
                                    ->searchable()
                                    ->preload(),
                            ]),
                    ]),

                    Section::make('Xuất bản')->schema([
                        DateTimePicker::make('published_at')
                            ->label('Ngày xuất bản')
                            ->displayFormat('d/m/Y H:i')
                            ->native(false)
                            ->helperText('Để trống = tự động đặt khi chuyển sang Published.'),
                    ]),

                    Section::make('SEO & Meta')->schema([
                        TextInput::make('meta_title')
                            ->label('Meta Title')
                            ->maxLength(255)
                            ->helperText('Để trống sẽ dùng tên sản phẩm.'),
                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('Để trống sẽ dùng mô tả sản phẩm. Tối đa 160 ký tự.'),
                        TextInput::make('meta_keywords')
                            ->label('Meta Keywords')
                            ->maxLength(255)
                            ->helperText('Từ khóa cách nhau bằng dấu phẩy.'),
                    ]),
                ])->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image_path')
                    ->label('Ảnh')
                    ->disk('public')
                    ->circular()
                    ->size(50),
                TextColumn::make('name')
                    ->label('Tên sản phẩm')
                    ->searchable()
                    ->weight('medium')
                    ->limit(50)
                    ->tooltip(function (TextColumn $column): ?string {
                        $state = $column->getState();

                        return mb_strlen((string) $state) > 50 ? $state : null;
                    }),
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable()
                    ->placeholder('—')
                    ->copyable()
                    ->copyMessage('Đã copy SKU'),
                TextColumn::make('price')
                    ->label('Giá bán')
                    ->formatStateUsing(fn ($state) => number_format((float) $state, 0, ',', '.').'₫')
                    ->sortable()
                    ->alignEnd(),
                TextColumn::make('compare_at_price')
                    ->label('Giá gốc')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 0, ',', '.').'₫' : '—')
                    ->sortable()
                    ->alignEnd()
                    ->toggleable(),
                TextColumn::make('stock')
                    ->label('Tồn kho')
                    ->numeric()
                    ->sortable()
                    ->color(fn ($state) => $state <= 0 ? 'danger' : ($state <= 5 ? 'warning' : 'success'))
                    ->badge(),
                IconColumn::make('is_featured')
                    ->label('Nổi bật')
                    ->boolean()
                    ->trueIcon('heroicon-o-star')
                    ->falseIcon('heroicon-o-star')
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->sortable(),
                IconColumn::make('is_visible')
                    ->label('Hiển thị')
                    ->boolean()
                    ->trueIcon('heroicon-o-eye')
                    ->falseIcon('heroicon-o-eye-slash')
                    ->sortable(),
                IconColumn::make('is_purchasable')
                    ->label('Mua được')
                    ->boolean()
                    ->trueIcon('heroicon-o-shopping-cart')
                    ->falseIcon('heroicon-o-shopping-cart')
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Danh mục')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'warning',
                        'published' => 'success',
                        'archived' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Ngày xuất bản')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'draft' => 'Bản nháp',
                        'published' => 'Đã xuất bản',
                        'archived' => 'Lưu trữ',
                    ]),
                SelectFilter::make('category')
                    ->label('Danh mục')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_featured')
                    ->label('Sản phẩm nổi bật')
                    ->placeholder('Tất cả')
                    ->trueLabel('Có')
                    ->falseLabel('Không'),
                TernaryFilter::make('is_visible')
                    ->label('Hiển thị trong catalog')
                    ->placeholder('Tất cả')
                    ->trueLabel('Có')
                    ->falseLabel('Không'),
                Filter::make('low_stock')
                    ->label('Sắp hết hàng')
                    ->query(fn ($query) => $query->whereRaw('stock > 0 AND stock <= low_stock_threshold')),
                Filter::make('out_of_stock')
                    ->label('Hết hàng')
                    ->query(fn ($query) => $query->where('stock', '<=', 0)),
                Filter::make('on_sale')
                    ->label('Đang giảm giá')
                    ->query(fn ($query) => $query->whereNotNull('compare_at_price')->whereRaw('compare_at_price > price')),
                Filter::make('new_arrivals')
                    ->label('Sản phẩm mới (30 ngày)')
                    ->query(fn ($query) => $query->where('published_at', '>=', now()->subDays(30))),
            ])
            ->recordActions([
                ActionGroup::make([
                    ViewAction::make()
                        ->url(fn (Product $record): string => route('products.show', $record->slug))
                        ->openUrlInNewTab(),
                    EditAction::make(),
                    Action::make('duplicate')
                        ->label('Nhân bản')
                        ->icon('heroicon-o-document-duplicate')
                        ->authorize('create')
                        ->action(function (Product $record): void {
                            $copy = $record->replicate();
                            $copy->name = $record->name.' (Bản sao)';
                            $copy->slug = $record->slug.'-copy-'.Str::lower(Str::random(5));
                            $copy->sku = $record->sku ? $record->sku.'-COPY-'.strtoupper(Str::random(4)) : null;
                            $copy->status = 'draft';
                            $copy->save();

                            Notification::make()
                                ->title('Đã nhân bản sản phẩm')
                                ->body("Bản sao nháp: {$copy->name}")
                                ->success()
                                ->send();
                        })
                        ->requiresConfirmation(),
                    Action::make('toggle_featured')
                        ->label(fn (Product $record): string => $record->is_featured ? 'Bỏ nổi bật' : 'Đặt nổi bật')
                        ->icon(fn (Product $record): string => $record->is_featured ? 'heroicon-o-star' : 'heroicon-o-star')
                        ->color(fn (Product $record): string => $record->is_featured ? 'warning' : 'primary')
                        ->authorize('update')
                        ->action(fn (Product $record) => $record->update(['is_featured' => ! $record->is_featured])),
                    Action::make('toggle_visible')
                        ->label(fn (Product $record): string => $record->is_visible ? 'Ẩn khỏi catalog' : 'Hiện trong catalog')
                        ->icon(fn (Product $record): string => $record->is_visible ? 'heroicon-o-eye-slash' : 'heroicon-o-eye')
                        ->color(fn (Product $record): string => $record->is_visible ? 'gray' : 'primary')
                        ->authorize('update')
                        ->action(fn (Product $record) => $record->update(['is_visible' => ! $record->is_visible])),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('publish')
                        ->label('Xuất bản')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['status' => 'published', 'published_at' => now()])),
                    BulkAction::make('draft')
                        ->label('Chuyển sang bản nháp')
                        ->icon('heroicon-o-pencil')
                        ->color('warning')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['status' => 'draft'])),
                    BulkAction::make('archive')
                        ->label('Lưu trữ')
                        ->icon('heroicon-o-archive-box')
                        ->color('danger')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['status' => 'archived'])),
                    BulkAction::make('feature')
                        ->label('Đặt nổi bật')
                        ->icon('heroicon-o-star')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['is_featured' => true])),
                    BulkAction::make('unfeature')
                        ->label('Bỏ nổi bật')
                        ->icon('heroicon-o-star')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['is_featured' => false])),
                    BulkAction::make('hide')
                        ->label('Ẩn khỏi catalog')
                        ->icon('heroicon-o-eye-slash')
                        ->authorize(fn (): bool => auth()->user()?->can('update_product') ?? false)
                        ->action(fn ($records) => $records->each->update(['is_visible' => false])),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->paginated([12, 24, 48, 96])
            ->striped();
    }

    public static function getRelations(): array
    {
        return [
            // Relation managers can be added here
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'sku', 'description'];
    }
}
