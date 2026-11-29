<?php

namespace App\Filament\Resources\CustomerResource\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    protected static ?string $title = 'Địa Chỉ';

    protected static ?string $modelLabel = 'địa chỉ';

    protected static ?string $pluralModelLabel = 'địa chỉ';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')
                ->options([
                    'shipping' => 'Giao Hàng',
                    'billing' => 'Thanh Toán',
                ])
                ->required()
                ->default('shipping'),

            TextInput::make('label')
                ->label('Nhãn')
                ->placeholder('Ví dụ: Nhà riêng, Văn phòng')
                ->maxLength(50),

            TextInput::make('recipient_name')
                ->label('Tên người nhận')
                ->required()
                ->maxLength(255),

            TextInput::make('phone')
                ->label('Số điện thoại')
                ->tel()
                ->required()
                ->maxLength(20)
                ->rule("regex:/^(\+84|0)[0-9]{9,10}$/"),

            Textarea::make('address_line_1')
                ->label('Địa chỉ chi tiết')
                ->required()
                ->maxLength(500)
                ->placeholder('Số nhà, tên đường, tòa nhà...'),

            Textarea::make('address_line_2')
                ->label('Địa chỉ bổ sung')
                ->maxLength(500)
                ->placeholder('Khu dân cư, khu phố, thôn, xóm...'),

            TextInput::make('city')
                ->label('Tỉnh/Thành phố')
                ->required()
                ->maxLength(100),

            TextInput::make('district')
                ->label('Quận/Huyện')
                ->required()
                ->maxLength(100),

            TextInput::make('ward')
                ->label('Phường/Xã')
                ->maxLength(100),

            TextInput::make('postal_code')
                ->label('Mã bưu chính')
                ->maxLength(20),

            TextInput::make('country')
                ->label('Quốc gia')
                ->default('Vietnam')
                ->maxLength(100),

            Toggle::make('is_default')
                ->label('Địa chỉ mặc định')
                ->default(false),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('recipient_name')
            ->columns([
                TextColumn::make('type')
                    ->label('Loại')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'shipping' => 'info',
                        'billing' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'shipping' => 'Giao Hàng',
                        'billing' => 'Thanh Toán',
                        default => $state,
                    }),

                TextColumn::make('label')
                    ->label('Nhãn')
                    ->placeholder('—'),

                TextColumn::make('recipient_name')
                    ->label('Người nhận')
                    ->searchable(),

                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable(),

                TextColumn::make('formatted_address')
                    ->label('Địa chỉ đầy đủ')
                    ->limit(50)
                    ->tooltip(fn ($record) => $record->formatted_address),

                IconColumn::make('is_default')
                    ->label('Mặc định')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                TextColumn::make('created_at')
                    ->label('Tạo lúc')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->options([
                        'shipping' => 'Giao Hàng',
                        'billing' => 'Thanh Toán',
                    ])
                    ->label('Loại địa chỉ'),
            ])
            ->headerActions([
                CreateAction::make(),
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
}
