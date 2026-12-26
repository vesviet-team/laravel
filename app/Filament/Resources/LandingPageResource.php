<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LandingPageResource\Pages\CreateLandingPage;
use App\Filament\Resources\LandingPageResource\Pages\EditLandingPage;
use App\Filament\Resources\LandingPageResource\Pages\ListLandingPages;
use App\Models\LandingPage;
use App\Rules\ReservedRouteRule;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class LandingPageResource extends Resource
{
    protected static ?string $model = LandingPage::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Landing Page';

    protected static ?string $modelLabel = 'Landing Page';

    protected static ?string $pluralModelLabel = 'Landing Page';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('Thông tin chung')
                            ->schema([
                                TextInput::make('title')
                                    ->label('Tiêu đề')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                                TextInput::make('slug')
                                    ->label('Đường dẫn (Slug)')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->rules([new ReservedRouteRule]),
                                Select::make('product_id')
                                    ->label('Sản phẩm liên kết')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->preload(),
                                Toggle::make('is_active')
                                    ->label('Kích hoạt')
                                    ->default(true),
                            ]),
                        Tab::make('Nội dung')
                            ->schema([
                                RichEditor::make('content')
                                    ->label('Nội dung trang')
                                    ->columnSpanFull(),
                                Repeater::make('features_json')
                                    ->label('Tính năng nổi bật')
                                    ->schema([
                                        TextInput::make('text')
                                            ->label('Nội dung')
                                            ->required(),
                                    ])
                                    ->columnSpanFull(),
                                Repeater::make('combo_rules_json')
                                    ->label('Gói combo')
                                    ->schema([
                                        TextInput::make('id')
                                            ->label('Mã gói')
                                            ->required(),
                                        TextInput::make('name')
                                            ->label('Tên gói')
                                            ->required(),
                                        TextInput::make('price')
                                            ->label('Giá bán')
                                            ->numeric()
                                            ->required(),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('SEO & Theo dõi')
                            ->schema([
                                TextInput::make('seo_title')
                                    ->label('Tiêu đề SEO'),
                                Textarea::make('seo_description')
                                    ->label('Mô tả SEO'),
                                TextInput::make('facebook_pixel_id')
                                    ->label('Facebook Pixel ID'),
                                TextInput::make('tiktok_pixel_id')
                                    ->label('TikTok Pixel ID'),
                            ]),
                        Tab::make('Tiện ích bổ sung')
                            ->schema([
                                DateTimePicker::make('urgency_end_time')
                                    ->label('Hết hạn đếm ngược'),
                                TextInput::make('urgency_fake_views')
                                    ->label('Lượt xem giả lập')
                                    ->numeric(),
                                TextInput::make('header_logo_url')
                                    ->label('URL Logo đầu trang')
                                    ->url(),
                                TextInput::make('header_cta_text')
                                    ->label('Chữ nút CTA'),
                                Textarea::make('footer_content')
                                    ->label('Nội dung chân trang')
                                    ->columnSpanFull(),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Tiêu đề')->searchable(),
                TextColumn::make('slug')->label('Slug')->searchable(),
                IconColumn::make('is_active')->label('Kích hoạt')->boolean(),
                TextColumn::make('product.name')->label('Sản phẩm')->sortable(),
                TextColumn::make('created_at')->label('Ngày tạo')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Kích hoạt'),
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
            'index' => ListLandingPages::route('/'),
            'create' => CreateLandingPage::route('/create'),
            'edit' => EditLandingPage::route('/{record}/edit'),
        ];
    }
}
