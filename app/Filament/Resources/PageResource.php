<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PageResource\Pages\CreatePage;
use App\Filament\Resources\PageResource\Pages\EditPage;
use App\Filament\Resources\PageResource\Pages\ListPages;
use App\Models\Page;
use App\Rules\ReservedRouteRule;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document';

    protected static string|\UnitEnum|null $navigationGroup = 'Nội dung & Blog';

    protected static ?string $navigationLabel = 'Trang tĩnh';

    protected static ?string $modelLabel = 'Trang tĩnh';

    protected static ?string $pluralModelLabel = 'Trang tĩnh';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Thông Tin Trang')->schema([
                    TextInput::make('title')
                        ->label('Tiêu đề trang')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (string $operation, $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug($state)) : null),

                    TextInput::make('slug')
                        ->label('Đường dẫn (Slug)')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true)
                        ->rules([new ReservedRouteRule])
                        ->helperText('Đường dẫn trang tĩnh: ví dụ chinh-sach-bao-hanh sẽ tương ứng với URL /chinh-sach-bao-hanh. Không được trùng với route hệ thống.'),

                    Select::make('template')
                        ->label('Giao diện mẫu (Template)')
                        ->options([
                            'default' => 'Trang tiêu chuẩn (Standard Page)',
                            'policy' => 'Trang chính sách / Pháp lý (Policy / Legal)',
                            'full_width' => 'Toàn chiều rộng (Full Width)',
                        ])
                        ->default('default')
                        ->required(),

                    Toggle::make('is_published')
                        ->label('Xuất bản (Công khai)')
                        ->default(true),

                    RichEditor::make('body')
                        ->label('Nội dung trang')
                        ->required()
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('pages/attachments')
                        ->columnSpanFull(),
                ])->columns(2),

                Section::make('Cài Đặt SEO & Social Share')->schema([
                    TextInput::make('seo_title')
                        ->label('Tiêu đề SEO')
                        ->maxLength(255),

                    Textarea::make('seo_description')
                        ->label('Mô tả SEO')
                        ->rows(2)
                        ->maxLength(255),

                    FileUpload::make('og_image')
                        ->label('Ảnh Social Share')
                        ->image()
                        ->disk('public')
                        ->directory('pages/og')
                        ->maxSize(10240),
                ])->columns(2)->collapsible(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Tiêu đề trang')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('slug')
                    ->label('Slug / URL')
                    ->searchable(),

                TextColumn::make('template')
                    ->label('Giao diện')
                    ->badge()
                    ->color('gray'),

                IconColumn::make('is_published')
                    ->label('Xuất bản')
                    ->boolean(),

                TextColumn::make('updated_at')
                    ->label('Cập nhật lần cuối')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Xuất bản'),

                SelectFilter::make('template')
                    ->label('Giao diện')
                    ->options([
                        'default' => 'Default',
                        'policy' => 'Policy',
                        'full_width' => 'Full Width',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('preview')
                    ->label('Xem trang')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => url('/'.$record->slug))
                    ->openUrlInNewTab()
                    ->color('gray'),
                DeleteAction::make(),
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
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
