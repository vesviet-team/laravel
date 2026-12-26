<?php

namespace App\Filament\Resources;

use App\Enums\OrderStatus;
use App\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use App\Filament\Resources\CustomerResource\RelationManagers\AddressesRelationManager;
use App\Filament\Resources\CustomerResource\RelationManagers\AuditLogsRelationManager;
use App\Filament\Resources\CustomerResource\RelationManagers\ReferralsRelationManager;
use App\Models\Customer;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CustomerResource extends Resource
{
    protected static ?string $model = Customer::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static string|\UnitEnum|null $navigationGroup = 'Bán hàng';

    protected static ?string $navigationLabel = 'Khách hàng';

    protected static ?string $modelLabel = 'Khách hàng';

    protected static ?string $pluralModelLabel = 'Khách hàng';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Thông Tin Cơ Bản')->schema([
                TextInput::make('name')
                    ->label('Họ và tên')
                    ->required()
                    ->maxLength(255),

                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->maxLength(255),

                TextInput::make('phone')
                    ->label('Số điện thoại')
                    ->tel()
                    ->maxLength(255),

                DatePicker::make('date_of_birth')
                    ->label('Ngày sinh'),

                Select::make('gender')
                    ->label('Giới tính')
                    ->options([
                        'male' => 'Nam',
                        'female' => 'Nữ',
                        'other' => 'Khác',
                    ]),
            ])->columns(2),

            Section::make('Tài Khoản & Bảo Mật')->schema([
                Select::make('status')
                    ->label('Trạng thái')
                    ->options([
                        'active' => 'Hoạt động',
                        'inactive' => 'Không hoạt động',
                        'deleted' => 'Đã xóa',
                    ])
                    ->default('active')
                    ->required(),

                Toggle::make('two_factor_enabled')
                    ->label('2FA')
                    ->disabled(),

                TextInput::make('email_verified_at')
                    ->label('Email xác thực lúc')
                    ->disabled()
                    ->placeholder('Chưa xác thực'),

                TextInput::make('loyalty_points')
                    ->label('Điểm thưởng')
                    ->numeric()
                    ->default(0)
                    ->minValue(0),
            ])->columns(2),

            Section::make('Giới Thiệu')->schema([
                TextInput::make('referral_code')
                    ->label('Mã giới thiệu')
                    ->disabled()
                    ->placeholder('Tự động tạo'),

                TextInput::make('referred_by')
                    ->label('Được giới thiệu bởi (ID)')
                    ->disabled()
                    ->numeric(),

                TextInput::make('total_spent')
                    ->label('Tổng chi tiêu (VNĐ)')
                    ->disabled()
                    ->dehydrated(false)
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 0, ',', '.').'₫' : '0₫'),
            ])->columns(3),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('avatar')
                    ->label('Avatar')
                    ->disk('public')
                    ->circular()
                    ->size(40)
                    ->defaultImageUrl(asset('images/default-avatar.svg')),

                TextColumn::make('name')
                    ->label('Họ và tên')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),

                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã sao chép email')
                    ->toggleable(),

                TextColumn::make('phone')
                    ->label('Điện thoại')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Đã sao chép SĐT')
                    ->toggleable(),

                TextColumn::make('status')
                    ->label('Trạng thái')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'warning',
                        'deleted' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Hoạt động',
                        'inactive' => 'Không hoạt động',
                        'deleted' => 'Đã xóa',
                        default => $state,
                    })
                    ->sortable(),

                IconColumn::make('two_factor_enabled')
                    ->label('2FA')
                    ->boolean()
                    ->trueIcon('heroicon-o-shield-check')
                    ->falseIcon('heroicon-o-shield-exclamation')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->sortable(),

                TextColumn::make('loyalty_points')
                    ->label('Điểm thưởng')
                    ->numeric()
                    ->formatStateUsing(fn ($state) => number_format((int) $state).'đ')
                    ->sortable()
                    ->alignRight(),

                TextColumn::make('orders_sum_total_amount')
                    ->label('Tổng chi tiêu')
                    ->formatStateUsing(fn ($state) => $state ? number_format((float) $state, 0, ',', '.').'₫' : '0₫')
                    ->sortable()
                    ->alignRight(),

                TextColumn::make('membership_tier')
                    ->label('Hạng thành viên')
                    ->state(function (Customer $record): string {
                        $spent = (float) ($record->valid_orders_sum_total_amount ?? 0);

                        if ($spent >= 20_000_000) {
                            return 'VIP Diamond';
                        }

                        if ($spent >= 5_000_000) {
                            return 'Thành Viên Thân Thiết';
                        }

                        return 'Thành Viên Mới';
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'VIP Diamond' => 'warning',
                        'Thành Viên Thân Thiết' => 'success',
                        default => 'gray',
                    })
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('valid_orders_sum_total_amount', $direction)),

                TextColumn::make('referral_code')
                    ->label('Mã giới thiệu')
                    ->copyable()
                    ->copyMessage('Đã sao chép mã')
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Ngày tạo')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('last_login_at')
                    ->label('Đăng nhập gần nhất')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->placeholder('Chưa đăng nhập'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'active' => 'Hoạt động',
                        'inactive' => 'Không hoạt động',
                        'deleted' => 'Đã xóa',
                    ])
                    ->label('Trạng thái'),

                SelectFilter::make('two_factor_enabled')
                    ->options([
                        '1' => 'Đã bật 2FA',
                        '0' => 'Chưa bật 2FA',
                    ])
                    ->label('Xác thực 2 yếu tố'),

                SelectFilter::make('membership_tier')
                    ->options([
                        'VIP Diamond' => 'VIP Diamond',
                        'Thành Viên Thân Thiết' => 'Thành Viên Thân Thiết',
                        'Thành Viên Mới' => 'Thành Viên Mới',
                    ])
                    ->label('Hạng thành viên')
                    ->query(function (Builder $query, array $data): Builder {
                        $tier = $data['value'] ?? null;
                        if (blank($tier)) {
                            return $query;
                        }

                        $validStatuses = [
                            OrderStatus::Confirmed->value,
                            OrderStatus::Processing->value,
                            OrderStatus::Shipped->value,
                            OrderStatus::Delivered->value,
                        ];
                        $placeholders = implode(',', array_fill(0, count($validStatuses), '?'));
                        $sumSubquery = "(SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE orders.customer_id = customers.id AND orders.status IN ({$placeholders}))";

                        return match ($tier) {
                            'VIP Diamond' => $query->whereRaw("{$sumSubquery} >= ?", [...$validStatuses, 20_000_000]),
                            'Thành Viên Thân Thiết' => $query->whereRaw("{$sumSubquery} >= ? AND {$sumSubquery} < ?", [...$validStatuses, 5_000_000, ...$validStatuses, 20_000_000]),
                            'Thành Viên Mới' => $query->whereRaw("{$sumSubquery} < ?", [...$validStatuses, 5_000_000]),
                            default => $query,
                        };
                    }),

                Filter::make('has_referrals')
                    ->label('Có giới thiệu')
                    ->query(fn ($query) => $query->whereHas('referrals')),

                Filter::make('referred')
                    ->label('Được giới thiệu')
                    ->query(fn ($query) => $query->whereNotNull('referred_by')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    BulkAction::make('disable_2fa')
                        ->label('Tắt 2FA')
                        ->icon('heroicon-o-shield-exclamation')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->authorize(fn (): bool => auth()->user()?->can('update_customer') ?? false)
                        ->action(fn (Collection $records) => $records->each(fn ($record) => $record->update(['two_factor_enabled' => false, 'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null])))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('force_logout')
                        ->label('Đăng xuất tất cả thiết bị')
                        ->icon('heroicon-o-arrow-right-on-rectangle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->authorize(fn (): bool => auth()->user()?->can('update_customer') ?? false)
                        ->action(fn (Collection $records) => $records->each(function ($record) {
                            $record->active_sessions = [];
                            $record->saveQuietly();
                        }))
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('reset_loyalty_points')
                        ->label('Đặt lại điểm thưởng')
                        ->icon('heroicon-o-arrow-path')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->authorize(fn (): bool => auth()->user()?->can('update_customer') ?? false)
                        ->action(fn (Collection $records) => $records->each(fn ($record) => $record->update(['loyalty_points' => 0])))
                        ->deselectRecordsAfterCompletion(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withSum('orders', 'total_amount')
            ->withSum([
                'orders as valid_orders_sum_total_amount' => fn (Builder $query) => $query->whereIn('status', [
                    OrderStatus::Confirmed->value,
                    OrderStatus::Processing->value,
                    OrderStatus::Shipped->value,
                    OrderStatus::Delivered->value,
                ]),
            ], 'total_amount')
            ->withCount(['referrals', 'addresses', 'auditLogs'])
            ->with('referrer');
    }

    public static function getRelations(): array
    {
        return [
            AddressesRelationManager::class,
            AuditLogsRelationManager::class,
            ReferralsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'email', 'phone'];
    }
}
