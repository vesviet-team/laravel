<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LandingPageResource\Pages\CreateLandingPage;
use App\Filament\Resources\LandingPageResource\Pages\EditLandingPage;
use App\Filament\Resources\LandingPageResource\Pages\ListLandingPages;
use App\Models\LandingPage;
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

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->tabs([
                        Tab::make('General')
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),
                                TextInput::make('slug')
                                    ->required()
                                    ->unique(ignoreRecord: true)
                                    ->notIn(['admin', 'cart', 'checkout', 'login', 'register', 'api', 'products', 'about', 'contact', 'track-order', 'account', 'newsletter', 'wishlist', 'order-tracking', 'password'])
                                    ->validationMessages([
                                        'not_in' => 'Slug này trùng với đường dẫn hệ thống đã được đặt trước.',
                                    ]),
                                Select::make('product_id')
                                    ->relationship('product', 'name')
                                    ->searchable()
                                    ->preload(),
                                Toggle::make('is_active')
                                    ->default(true),
                            ]),
                        Tab::make('Content')
                            ->schema([
                                RichEditor::make('content')->columnSpanFull(),
                                Repeater::make('features_json')
                                    ->schema([
                                        TextInput::make('text')->required(),
                                    ])
                                    ->columnSpanFull(),
                                Repeater::make('combo_rules_json')
                                    ->schema([
                                        TextInput::make('id')->required(),
                                        TextInput::make('name')->required(),
                                        TextInput::make('price')->numeric()->required(),
                                    ])
                                    ->columns(3)
                                    ->columnSpanFull(),
                            ]),
                        Tab::make('SEO & Tracking')
                            ->schema([
                                TextInput::make('seo_title'),
                                Textarea::make('seo_description'),
                                TextInput::make('facebook_pixel_id'),
                                TextInput::make('tiktok_pixel_id'),
                            ]),
                        Tab::make('Extras')
                            ->schema([
                                DateTimePicker::make('urgency_end_time'),
                                TextInput::make('urgency_fake_views')->numeric(),
                                TextInput::make('header_logo_url')->url(),
                                TextInput::make('header_cta_text'),
                                Textarea::make('footer_content')->columnSpanFull(),
                            ]),
                    ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable(),
                TextColumn::make('slug')->searchable(),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('product.name')->sortable(),
                TextColumn::make('created_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                TernaryFilter::make('is_active'),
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
