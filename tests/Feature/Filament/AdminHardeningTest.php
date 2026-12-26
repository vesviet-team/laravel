<?php

use App\Enums\OrderStatus;
use App\Filament\Pages\SettingsPage;
use App\Filament\Resources\CategoryResource\Pages\ListCategories;
use App\Filament\Resources\CustomerResource\Pages\EditCustomer;
use App\Filament\Resources\CustomerResource\Pages\ListCustomers;
use App\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use App\Filament\Resources\NewsletterSubscriberResource\Pages\ListNewsletterSubscribers;
use App\Filament\Resources\ProductResource\Pages\EditProduct;
use App\Filament\Resources\ProductResource\Pages\ListProducts;
use App\Filament\Resources\SellerProfileResource;
use App\Filament\Resources\SellerProfileResource\Pages\CreateSellerProfile;
use App\Filament\Resources\SellerProfileResource\Pages\EditSellerProfile;
use App\Filament\Resources\SellerProfileResource\Pages\ListSellerProfiles;
use App\Filament\Widgets\LatestOrders;
use App\Filament\Widgets\OrderStatsOverview;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\TopSellingProducts;
use App\Models\Category;
use App\Models\Customer;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Policies\SellerProfilePolicy;
use App\Policies\UserPolicy;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

// ── Filament v5 Asset Parity ────────────────────────────────────────────────

test('required filament v5 static assets are published in public directory', function () {
    $assets = [
        'public/css/filament/filament/app.css',
        'public/fonts/filament/filament/inter/index.css',
        'public/js/filament/actions/actions.js',
        'public/js/filament/schemas/schemas.js',
        'public/js/filament/tables/tables.js',
        'public/js/filament/forms/components/text-input/password-reveal.js',
    ];

    foreach ($assets as $relativePath) {
        expect(file_exists(base_path($relativePath)))
            ->toBeTrue("Missing published Filament v5 asset: {$relativePath}");
    }
});

// ── admin:reset-password Command ────────────────────────────────────────────

test('admin reset-password command resets password using config fallback without leaking secret', function () {
    $secret = 'SuperSecret#2026!';
    config([
        'auth.admin_email' => 'ops-admin@example.com',
        'auth.admin_pass' => $secret,
    ]);

    $this->artisan('admin:reset-password')
        ->expectsOutputToContain('ops-admin@example.com')
        ->doesntExpectOutputToContain($secret)
        ->assertSuccessful();

    $user = User::where('email', 'ops-admin@example.com')->first();
    expect($user)->not->toBeNull();
    expect(Hash::check($secret, $user->password))->toBeTrue();
    expect($user->hasRole(config('filament-shield.super_admin.name')))->toBeTrue();
    expect($user->canAccessPanel(Filament::getPanel('admin')))->toBeTrue();
});

test('admin reset-password command validates role and password length', function () {
    $this->artisan('admin:reset-password', [
        'email' => 'bad-role@example.com',
        '--password' => 'ValidPass123!',
        '--role' => 'customer',
    ])->assertFailed();

    $this->artisan('admin:reset-password', [
        'email' => 'short-pass@example.com',
        '--password' => '1234',
    ])->assertFailed();
});

// ── RBAC / Shield Guards ────────────────────────────────────────────────────

test('seller profile policy enforces shield permissions', function () {
    $viewer = User::factory()->panelUser()->create();
    $policy = app(SellerProfilePolicy::class);
    $seller = SellerProfile::create([
        'user_id' => User::factory()->create()->id,
        'shop_name' => 'Policy Shop',
        'subdomain' => 'policy-shop',
        'shop_slug' => 'policy-shop',
        'status' => 'active',
    ]);

    expect($policy->viewAny($viewer))->toBeFalse();
    expect($policy->update($viewer, $seller))->toBeFalse();

    Permission::findOrCreate('view_any_seller::profile', 'web');
    $viewer->givePermissionTo('view_any_seller::profile');

    expect($policy->viewAny($viewer))->toBeTrue();
    expect($policy->update($viewer, $seller))->toBeFalse();
});

test('user policy denies self deletion even with delete_user permission', function () {
    Permission::findOrCreate('delete_user', 'web');
    $admin = User::factory()->panelUser()->create();
    $admin->givePermissionTo('delete_user');
    $other = User::factory()->create();

    $policy = app(UserPolicy::class);
    expect($policy->delete($admin, $admin))->toBeFalse();
    expect($policy->forceDelete($admin, $admin))->toBeFalse();
    expect($policy->delete($admin, $other))->toBeTrue();
});

test('settings page and dashboard widgets are guarded by shield', function () {
    $plainPanelUser = User::factory()->panelUser()->create();
    $this->actingAs($plainPanelUser);

    expect(SettingsPage::canAccess())->toBeFalse();
    expect(OrderStatsOverview::canView())->toBeFalse();
    expect(RevenueChart::canView())->toBeFalse();
    expect(LatestOrders::canView())->toBeFalse();
    expect(TopSellingProducts::canView())->toBeFalse();

    $superAdmin = User::factory()->superAdmin()->create();
    $this->actingAs($superAdmin);

    expect(SettingsPage::canAccess())->toBeTrue();
    expect(OrderStatsOverview::canView())->toBeTrue();
    expect(RevenueChart::canView())->toBeTrue();
    expect(LatestOrders::canView())->toBeTrue();
    expect(TopSellingProducts::canView())->toBeTrue();
});

// ── CustomerResource Fixes ──────────────────────────────────────────────────

test('customer list sorts and filters membership tier without sql errors and omits enable_2fa', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $vip = Customer::factory()->create(['name' => 'VIP Buyer']);
    Order::create([
        'customer_id' => $vip->id,
        'order_number' => 'ORD-VIP-001',
        'status' => OrderStatus::Delivered->value,
        'payment_method' => 'cod',
        'customer_name' => $vip->name,
        'phone' => '0900000001',
        'address' => '1 St',
        'subtotal' => 25_000_000,
        'discount_amount' => 0,
        'shipping_fee' => 0,
        'total_amount' => 25_000_000,
    ]);

    $newbie = Customer::factory()->create(['name' => 'New Buyer']);

    Livewire::test(ListCustomers::class)
        ->assertSuccessful()
        ->sortTable('membership_tier', 'desc')
        ->assertCanSeeTableRecords([$vip, $newbie], inOrder: true)
        ->filterTable('membership_tier', 'VIP Diamond')
        ->assertCanSeeTableRecords([$vip])
        ->assertCanNotSeeTableRecords([$newbie])
        ->assertTableBulkActionDoesNotExist('enable_2fa');

    Livewire::test(ViewCustomer::class, ['record' => $vip->getKey()])->assertSuccessful();
    Livewire::test(EditCustomer::class, ['record' => $vip->getKey()])->assertSuccessful();
});

// ── CategoryResource Fixes ──────────────────────────────────────────────────

test('category resource sorts active_products_count, duplicates with unique slug, and reorders sequentially', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $catA = Category::create(['name' => 'Chair', 'slug' => 'chair-cat', 'sort_order' => 10]);
    $catB = Category::create(['name' => 'Table', 'slug' => 'table-cat', 'sort_order' => 20]);

    Product::create([
        'category_id' => $catB->id,
        'name' => 'Oak Table',
        'slug' => 'oak-table-cat-test',
        'sku' => 'SKU-OAK-1',
        'price' => 1000000,
        'stock' => 5,
        'status' => 'published',
        'is_visible' => true,
    ]);

    Livewire::test(ListCategories::class)
        ->assertSuccessful()
        ->sortTable('active_products_count', 'desc')
        ->assertCanSeeTableRecords([$catB, $catA], inOrder: true)
        ->callTableAction('duplicate', $catA)
        ->assertHasNoTableActionErrors()
        ->callTableBulkAction('reorder', [$catB, $catA])
        ->assertHasNoTableActionErrors();

    expect(Category::where('slug', 'like', 'chair-cat-copy-%')->exists())->toBeTrue();
    expect($catB->fresh()->sort_order)->toBe(1);
    expect($catA->fresh()->sort_order)->toBe(2);
});

// ── ProductResource Fixes ───────────────────────────────────────────────────

test('product edit preserves gallery and secondary_image when editing technical attributes and duplicates uniquely', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $cat = Category::create(['name' => 'Lighting', 'slug' => 'lighting-prod-test']);
    $product = Product::create([
        'category_id' => $cat->id,
        'name' => 'Lamp Test',
        'slug' => 'lamp-prod-test',
        'sku' => 'LMP-TEST-1',
        'price' => 500000,
        'stock' => 10,
        'status' => 'published',
        'attributes_json' => [
            'gallery' => ['https://example.com/1.jpg'],
            'secondary_image' => 'https://example.com/2.jpg',
            'material' => 'Oak',
        ],
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->fillForm([
            'technical_attributes' => [
                'material' => 'Walnut',
                'finish' => 'Matte',
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $product->fresh();
    expect($fresh->attributes_json['gallery'])->toBe(['https://example.com/1.jpg']);
    expect($fresh->attributes_json['secondary_image'])->toBe('https://example.com/2.jpg');
    expect($fresh->attributes_json['material'])->toBe('Walnut');
    expect($fresh->attributes_json['finish'])->toBe('Matte');

    Livewire::test(ListProducts::class)
        ->callTableAction('duplicate', $fresh)
        ->assertHasNoTableActionErrors();

    expect(Product::where('slug', 'like', 'lamp-prod-test-copy-%')->exists())->toBeTrue();
});

// ── SellerProfileResource Fixes ─────────────────────────────────────────────

test('seller profile subdomain is enabled on create, disabled on edit, and trashed records are queryable', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    Livewire::test(CreateSellerProfile::class)
        ->assertFormFieldIsEnabled('subdomain');

    $seller = SellerProfile::create([
        'user_id' => User::factory()->create()->id,
        'shop_name' => 'Trashed Shop',
        'subdomain' => 'trashed-shop',
        'shop_slug' => 'trashed-shop',
        'status' => 'active',
    ]);

    Livewire::test(EditSellerProfile::class, ['record' => $seller->getKey()])
        ->assertFormFieldIsDisabled('subdomain');

    $seller->delete();

    Livewire::test(ListSellerProfiles::class)
        ->filterTable('trashed', 'only')
        ->assertCanSeeTableRecords([$seller]);
});

// ── NewsletterSubscriberResource CSV Export ─────────────────────────────────

test('newsletter subscriber csv export action succeeds cleanly', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $sub = NewsletterSubscriber::create([
        'email' => 'csv-test@example.com',
        'ip_address' => '127.0.0.1',
        'subscribed_at' => now(),
    ]);

    Livewire::test(ListNewsletterSubscribers::class)
        ->assertSuccessful()
        ->callTableBulkAction('export_csv', [$sub])
        ->assertHasNoTableActionErrors();
});

// ── Widgets Render Cleanly ──────────────────────────────────────────────────

test('admin dashboard widgets render cleanly for super_admin', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    Order::create([
        'order_number' => 'ORD-WDG-001',
        'status' => OrderStatus::Delivered->value,
        'payment_method' => 'cod',
        'customer_name' => 'Widget Customer',
        'phone' => '0900000099',
        'address' => '99 St',
        'subtotal' => 500000,
        'discount_amount' => 0,
        'shipping_fee' => 0,
        'total_amount' => 500000,
    ]);

    Livewire::test(OrderStatsOverview::class)->assertSuccessful();
    Livewire::test(RevenueChart::class)->assertSuccessful();
    Livewire::test(LatestOrders::class)->assertSuccessful();
    Livewire::test(TopSellingProducts::class)->assertSuccessful();
});

// ── Navigation, Localization, CSS & External Media Preview ─────────────────

test('shield roles are grouped under Hệ thống and seller label is Vietnamese', function () {
    expect(RoleResource::getNavigationGroup())->toBe('Hệ thống');
    expect(SellerProfileResource::getNavigationLabel())->toBe('Cửa hàng');
});

test('missing filament v5 vietnamese translation keys resolve without raw namespaces', function () {
    config([
        'app.locale' => 'vi',
        'app.fallback_locale' => 'vi',
    ]);
    app()->setLocale('vi');

    $keys = [
        'filament-panels::layout.topbar.label',
        'filament-widgets::chart.filter.label',
        'filament::components/copyable.label',
        'filament-tables::table.loading',
        'filament-forms::components.select.search_label',
        'filament-schemas::components.callout.statuses.info',
    ];

    foreach ($keys as $key) {
        $translated = __($key);
        expect($translated)->not->toBe($key)
            ->and($translated)->not->toContain('::');
    }
});

test('product edit renders external image preview and preserves external image_path and gallery on save', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    $cat = Category::create(['name' => 'Lighting Ext', 'slug' => 'lighting-ext-test']);
    $product = Product::create([
        'category_id' => $cat->id,
        'name' => 'External Media Lamp',
        'slug' => 'external-media-lamp-test',
        'sku' => 'LMP-EXT-1',
        'image_path' => 'https://example.com/main.jpg',
        'price' => 750000,
        'stock' => 5,
        'status' => 'published',
        'attributes_json' => [
            'gallery' => ['https://example.com/g1.jpg', 'https://example.com/g2.jpg'],
            'material' => 'Brass',
        ],
    ]);

    Livewire::test(EditProduct::class, ['record' => $product->getKey()])
        ->assertSuccessful()
        ->assertSee('Ảnh đại diện hiện tại (URL ngoài)')
        ->assertSee('Bộ sưu tập ảnh hiện tại từ URL ngoài (2 ảnh)')
        ->fillForm([
            'name' => 'External Media Lamp Updated',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $fresh = $product->fresh();
    expect($fresh->name)->toBe('External Media Lamp Updated');
    expect($fresh->image_path)->toBe('https://example.com/main.jpg');
    expect($fresh->attributes_json['gallery'])->toBe([
        'https://example.com/g1.jpg',
        'https://example.com/g2.jpg',
    ]);
});

test('admin login page injects breakpoint-lg and vendor-prefixed select appearance fix', function () {
    $this->get('/admin/login')
        ->assertSuccessful()
        ->assertSee('--breakpoint-lg:64rem', escape: false)
        ->assertSee('-webkit-appearance:none !important', escape: false);
});
