<?php

use App\Models\Banner;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\User;
use Database\Seeders\BannerSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::flush();
});

function makePublishedPostForBanner(): Post
{
    $category = PostCategory::create(['name' => 'Nội Thất', 'slug' => 'noi-that-banner-test']);
    $user = User::factory()->create();

    return Post::create([
        'post_category_id' => $category->id,
        'user_id' => $user->id,
        'title' => 'Bài Viết Kiểm Tra Banner',
        'slug' => 'bai-viet-kiem-tra-banner',
        'body' => '<p>Nội dung bài viết.</p>',
        'status' => 'published',
        'published_at' => Carbon::now()->subDay(),
    ]);
}

test('catalog page renders active catalog_header banner with click tracking link', function () {
    $banner = Banner::factory()->catalogHeader()->active()->create([
        'title' => 'Bộ Sưu Tập Nội Thất Bắc Âu',
        'eyebrow' => 'SCANDINAVIAN COLLECTION',
        'subtitle' => 'Thiết kế tối giản cho không gian hiện đại.',
        'cta_text' => 'Khám Phá Nội Thất',
        'link' => '/products?sort=featured',
        'sort_order' => 1,
    ]);

    $response = $this->get(route('products.index'));

    $response->assertOk();
    $response->assertViewHas('catalogHeaderBanner', fn ($b) => $b && $b->id === $banner->id);
    expect($response->getContent())
        ->toContain('Bộ Sưu Tập Nội Thất Bắc Âu')
        ->toContain('SCANDINAVIAN COLLECTION')
        ->toContain('Khám Phá Nội Thất')
        ->toContain(route('banner.click', $banner->id));
});

test('catalog page hides inactive catalog_header banner', function () {
    Banner::factory()->catalogHeader()->inactive()->create([
        'title' => 'Banner Catalog Đang Ẩn',
    ]);

    $response = $this->get(route('products.index'));

    $response->assertOk();
    $response->assertViewHas('catalogHeaderBanner', fn ($b) => $b === null);
    $response->assertDontSee('Banner Catalog Đang Ẩn');
});

test('blog article page renders active blog_sidebar banner with click tracking link', function () {
    $post = makePublishedPostForBanner();

    $banner = Banner::factory()->blogSidebar()->active()->create([
        'title' => 'Cẩm Nang Nội Thất Bắc Âu',
        'eyebrow' => 'EDITORIAL',
        'cta_text' => 'Đọc Blog',
        'link' => '/blog',
        'sort_order' => 1,
    ]);

    $response = $this->get(route('blog.show', $post->slug));

    $response->assertOk();
    $response->assertViewHas('blogSidebarBanner', fn ($b) => $b && $b->id === $banner->id);
    expect($response->getContent())
        ->toContain('Cẩm Nang Nội Thất Bắc Âu')
        ->toContain('EDITORIAL')
        ->toContain(route('banner.click', $banner->id));
});

test('blog article page renders without sidebar banner when none is active', function () {
    $post = makePublishedPostForBanner();

    Banner::factory()->blogSidebar()->expired()->create([
        'title' => 'Banner Sidebar Hết Hạn',
    ]);

    $response = $this->get(route('blog.show', $post->slug));

    $response->assertOk();
    $response->assertViewHas('blogSidebarBanner', fn ($b) => $b === null);
    $response->assertDontSee('Banner Sidebar Hết Hạn');
});

test('banner seeder provides demo banners for top_announcement, catalog_header and blog_sidebar', function () {
    $this->seed(BannerSeeder::class);

    expect(Banner::where('position', Banner::POSITION_TOP_ANNOUNCEMENT)->where('status', 'active')->count())->toBe(1)
        ->and(Banner::where('position', Banner::POSITION_CATALOG_HEADER)->where('status', 'active')->count())->toBe(1)
        ->and(Banner::where('position', Banner::POSITION_BLOG_SIDEBAR)->where('status', 'active')->count())->toBe(1);

    // Layout renders the top announcement banner
    $response = $this->get(route('home'));
    $response->assertOk();
    $response->assertSee('Miễn phí giao hàng toàn quốc cho đơn từ 500.000₫');
});
