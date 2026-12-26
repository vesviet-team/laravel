<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CategoryResource\Pages\CreateCategory;
use App\Filament\Resources\CategoryResource\Pages\EditCategory;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static string|\UnitEnum|null $navigationGroup = 'Sản phẩm & Cửa hàng';

    protected static ?string $navigationLabel = 'Danh mục sản phẩm';

    protected static ?string $modelLabel = 'Danh mục';

    protected static ?string $pluralModelLabel = 'Danh mục sản phẩm';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Group::make()->schema([
                    Section::make('Thông tin danh mục')->schema([
                        TextInput::make('name')
                            ->label('Tên danh mục')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                        TextInput::make('slug')
                            ->label('Đường dẫn (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Select::make('parent_id')
                            ->label('Danh mục cha')
                            ->relationship('parent', 'name')
                            ->searchable()
                            ->preload()
                            ->createOptionForm([
                                TextInput::make('name')->label('Tên danh mục')->required(),
                                TextInput::make('slug')->label('Slug')->required()->unique(),
                            ])
                            ->helperText('Để trống nếu đây là danh mục gốc (root).'),
                        TextInput::make('sort_order')
                            ->label('Thứ tự hiển thị')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),
                        MarkdownEditor::make('description')
                            ->label('Mô tả danh mục')
                            ->columnSpanFull()
                            ->toolbarButtons([
                                'bold', 'italic', 'strike', 'link',
                                'bulletList', 'orderedList', 'blockquote',
                            ]),
                    ])->columns(2),

                    Section::make('Hình ảnh')->schema([
                        FileUpload::make('image_path')
                            ->label('Ảnh banner / thumbnail')
                            ->image()
                            ->disk('public')
                            ->directory('categories')
                            ->visibility('public')
                            ->imageEditor()
                            ->openable()
                            ->downloadable()
                            ->previewable(true)
                            ->maxSize(5120)
                            ->columnSpanFull()
                            ->helperText('Ảnh hiển thị cho danh mục này trên catalog.'),
                    ]),
                ])->columnSpan(['lg' => 2]),

                Group::make()->schema([
                    Section::make('SEO & Meta')->schema([
                        TextInput::make('meta_title')
                            ->label('Meta Title')
                            ->maxLength(255)
                            ->helperText('Để trống sẽ dùng tên danh mục.'),
                        Textarea::make('meta_description')
                            ->label('Meta Description')
                            ->rows(3)
                            ->maxLength(160)
                            ->helperText('Để trống sẽ dùng mô tả danh mục. Tối đa 160 ký tự.'),
                        TextInput::make('meta_keywords')
                            ->label('Meta Keywords')
                            ->maxLength(255)
                            ->helperText('Từ khóa cách nhau bằng dấu phẩy.'),
                    ]),

                    Section::make('Hiển thị')->schema([
                        Toggle::make('is_visible')
                            ->label('Hiển thị trong navigation')
                            ->default(true)
                            ->helperText('Tắt để ẩn khỏi menu nhưng vẫn truy cập được qua link trực tiếp.'),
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
                    ->size(50),
                TextColumn::make('name')
                    ->label('Tên danh mục')
                    ->searchable()
                    ->weight('medium')
                    ->sortable(),
                TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã copy slug')
                    ->toggleable(),
                TextColumn::make('parent.name')
                    ->label('Danh mục cha')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('— (Root)'),
                TextColumn::make('sort_order')
                    ->label('Thứ tự')
                    ->numeric()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('level')
                    ->label('Cấp độ')
                    ->numeric()
                    ->badge()
                    ->color(fn ($state) => match (true) {
                        $state === 0 => 'primary',
                        $state === 1 => 'info',
                        $state === 2 => 'warning',
                        default => 'gray',
                    })
                    ->toggleable(),
                IconColumn::make('is_visible')
                    ->label('Hiển thị')
                    ->boolean()
                    ->trueIcon('heroicon-o-eye')
                    ->falseIcon('heroicon-o-eye-slash')
                    ->sortable(),
                TextColumn::make('active_products_count')
                    ->label('Sản phẩm active')
                    ->numeric()
                    ->sortable()
                    ->alignCenter()
                    ->badge()
                    ->color('success'),
                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('parent')
                    ->label('Danh mục cha')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_visible')
                    ->label('Hiển thị')
                    ->placeholder('Tất cả')
                    ->trueLabel('Có')
                    ->falseLabel('Không'),
                Filter::make('root_only')
                    ->label('Chỉ danh mục gốc')
                    ->query(fn ($query) => $query->whereNull('parent_id')),
                Filter::make('has_products')
                    ->label('Có sản phẩm')
                    ->query(fn ($query) => $query->whereHas('activeProducts')),
                Filter::make('empty')
                    ->label('Không có sản phẩm')
                    ->query(fn ($query) => $query->doesntHave('activeProducts')),
            ])
            ->recordActions([
                ActionGroup::make([
                    EditAction::make(),
                    Action::make('duplicate')
                        ->label('Nhân bản')
                        ->icon('heroicon-o-document-duplicate')
                        ->authorize('create')
                        ->action(function (Category $record): void {
                            $copy = $record->replicate(['active_products_count']);
                            $copy->name = $record->name.' (Bản sao)';
                            $copy->slug = $record->slug.'-copy-'.Str::lower(Str::random(5));
                            $copy->save();

                            Notification::make()
                                ->title('Đã nhân bản danh mục')
                                ->body("Danh mục mới: {$copy->name}")
                                ->success()
                                ->send();
                        })
                        ->requiresConfirmation(),
                    Action::make('view_products')
                        ->label('Xem sản phẩm')
                        ->icon('heroicon-o-cube')
                        ->url(fn (Category $record) => route('products.index', ['category' => $record->slug]))
                        ->openUrlInNewTab(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('show')
                        ->label('Hiện')
                        ->icon('heroicon-o-eye')
                        ->authorize(fn (): bool => auth()->user()?->can('update_category') ?? false)
                        ->action(fn ($records) => $records->each->update(['is_visible' => true])),
                    BulkAction::make('hide')
                        ->label('Ẩn')
                        ->icon('heroicon-o-eye-slash')
                        ->authorize(fn (): bool => auth()->user()?->can('update_category') ?? false)
                        ->action(fn ($records) => $records->each->update(['is_visible' => false])),
                    BulkAction::make('reorder')
                        ->label('Sắp xếp lại tuần tự')
                        ->icon('heroicon-o-arrows-right-left')
                        ->authorize(fn (): bool => auth()->user()?->can('update_category') ?? false)
                        ->action(function ($records): void {
                            $records->values()->each(
                                fn (Category $record, int $index) => $record->update(['sort_order' => $index + 1])
                            );
                        }),
                ]),
            ])
            ->defaultSort('sort_order', 'asc')
            ->paginated([20, 50, 100])
            ->striped();
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('activeProducts');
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
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'slug', 'description'];
    }
}
