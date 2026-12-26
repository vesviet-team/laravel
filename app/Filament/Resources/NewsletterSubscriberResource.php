<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsletterSubscriberResource\Pages\ListNewsletterSubscribers;
use App\Models\NewsletterSubscriber;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-envelope';

    protected static string|\UnitEnum|null $navigationGroup = 'Marketing';

    protected static ?string $navigationLabel = 'Đăng ký nhận tin';

    protected static ?string $modelLabel = 'Người đăng ký';

    protected static ?string $pluralModelLabel = 'Đăng ký nhận tin';

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'email';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')->label('Email'),
                TextInput::make('ip_address')->label('Địa chỉ IP'),
                DateTimePicker::make('subscribed_at')->label('Thời gian đăng ký'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('email')->label('Email')->searchable()->copyable(),
                TextColumn::make('ip_address')->label('Địa chỉ IP')->searchable(),
                TextColumn::make('subscribed_at')->label('Thời gian đăng ký')->dateTime('d/m/Y H:i')->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('export_csv')
                        ->label('Xuất CSV')
                        ->icon('heroicon-o-arrow-down-tray')
                        ->authorize(fn (): bool => auth()->user()?->can('view_any_newsletter::subscriber') ?? false)
                        ->action(function (Collection $records): StreamedResponse {
                            $filename = 'newsletter-subscribers-'.now()->format('Ymd-His').'.csv';

                            return response()->streamDownload(function () use ($records): void {
                                $handle = fopen('php://output', 'w');
                                // UTF-8 BOM for proper Excel Vietnamese display
                                fwrite($handle, "\xEF\xBB\xBF");
                                fputcsv($handle, ['ID', 'Email', 'IP Address', 'Subscribed At']);

                                foreach ($records as $record) {
                                    $row = [
                                        (string) $record->id,
                                        self::escapeCsvCell((string) $record->email),
                                        self::escapeCsvCell((string) ($record->ip_address ?? '')),
                                        self::escapeCsvCell($record->subscribed_at?->format('Y-m-d H:i:s') ?? ''),
                                    ];
                                    fputcsv($handle, $row);
                                }

                                fclose($handle);
                            }, $filename, [
                                'Content-Type' => 'text/csv; charset=UTF-8',
                            ]);
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('subscribed_at', 'desc');
    }

    private static function escapeCsvCell(string $value): string
    {
        if ($value !== '' && preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'".$value;
        }

        return $value;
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
            'index' => ListNewsletterSubscribers::route('/'),
        ];
    }
}
