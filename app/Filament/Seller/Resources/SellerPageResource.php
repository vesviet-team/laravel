<?php

namespace App\Filament\Seller\Resources;

use App\Filament\Seller\Resources\SellerPageResource\Pages\EditSellerPage;
use App\Filament\Seller\Resources\SellerPageResource\Pages\ListSellerPages;
use App\Models\SellerPage;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SellerPageResource extends Resource
{
    protected static ?string $model = SellerPage::class;

    protected static ?string $modelLabel = 'Trang cửa hàng';

    protected static ?string $pluralModelLabel = 'Trang cửa hàng';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-window';

    // We only need one page per seller, so we can use a custom approach or standard resource
    // For a single page, often a Page component is better than a Resource, but Resource works if we restrict creation.

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Flex::make([
                    Section::make('Cấu hình trang (Tương tự Carrd)')
                        ->schema([
                            Tabs::make('Tabs')
                                ->tabs([
                                    Tab::make('Giao diện')
                                        ->icon('heroicon-o-paint-brush')
                                        ->schema([
                                            ColorPicker::make('theme_config.primary_color')
                                                ->label('Màu chủ đạo')
                                                ->default('#3b82f6'),
                                            Select::make('theme_config.font')
                                                ->label('Font chữ')
                                                ->options([
                                                    'Inter' => 'Inter',
                                                    'Roboto' => 'Roboto',
                                                    'Playfair Display' => 'Playfair Display',
                                                ])
                                                ->default('Inter'),
                                            Select::make('theme_config.mode')
                                                ->label('Chế độ (Sáng/Tối)')
                                                ->options([
                                                    'light' => 'Sáng',
                                                    'dark' => 'Tối',
                                                ])
                                                ->default('light'),
                                        ]),

                                    Tab::make('Nội dung (Blocks)')
                                        ->icon('heroicon-o-bars-3-bottom-left')
                                        ->schema([
                                            Builder::make('blocks')
                                                ->label('Các thành phần trang')
                                                ->blocks([
                                                    Block::make('hero')
                                                        ->label('Hero / Banner')
                                                        ->schema([
                                                            TextInput::make('title')->label('Tiêu đề chính')->required(),
                                                            TextInput::make('subtitle')->label('Tiêu đề phụ'),
                                                            FileUpload::make('background_image')->label('Ảnh nền')->image(),
                                                        ]),
                                                    Block::make('products')
                                                        ->label('Danh sách Sản phẩm')
                                                        ->schema([
                                                            TextInput::make('title')->label('Tiêu đề phần')->default('Sản phẩm nổi bật'),
                                                            Select::make('limit')
                                                                ->label('Số lượng hiển thị')
                                                                ->options([4 => 4, 8 => 8, 12 => 12])
                                                                ->default(8),
                                                        ]),
                                                    Block::make('media')
                                                        ->label('Hình ảnh / Video')
                                                        ->schema([
                                                            FileUpload::make('image')->image(),
                                                            TextInput::make('youtube_url')->url()->label('Hoặc link Youtube'),
                                                        ]),
                                                    Block::make('faq')
                                                        ->label('Hỏi đáp (FAQ)')
                                                        ->schema([
                                                            Repeater::make('questions')
                                                                ->schema([
                                                                    TextInput::make('q')->label('Hỏi')->required(),
                                                                    Textarea::make('a')->label('Đáp')->required(),
                                                                ]),
                                                        ]),
                                                    Block::make('socials')
                                                        ->label('Mạng xã hội')
                                                        ->schema([
                                                            TextInput::make('facebook')->url(),
                                                            TextInput::make('instagram')->url(),
                                                            TextInput::make('tiktok')->url(),
                                                        ]),
                                                ])
                                                ->collapsible()
                                                ->cloneable(),
                                        ]),
                                ]),

                            Toggle::make('is_published')
                                ->label('Xuất bản trang (Công khai)')
                                ->default(false),
                        ])->grow(true),

                    Section::make('Xem trước (Preview)')
                        ->schema([
                            View::make('filament.seller.components.mobile-preview-frame'),
                        ])->grow(false)->extraAttributes(['style' => 'min-width: 350px; width: 350px;']),
                ])->from('md'),
            ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('seller.shop_name')
                    ->label('Cửa hàng'),
                IconColumn::make('is_published')
                    ->label('Trạng thái')
                    ->boolean(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('view_live')
                    ->label('Xem trang trực tiếp')
                    ->url(fn (SellerPage $record): string => 'https://'.$record->seller->subdomain.'.'.config('app.url'))
                    ->openUrlInNewTab(),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSellerPages::route('/'),
            'edit' => EditSellerPage::route('/{record}/edit'),
        ];
    }
}
