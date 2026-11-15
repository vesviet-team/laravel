<?php

use App\Models\Product;

it('formats price with Vietnamese Dong currency symbol', function () {
    $product = new Product([
        'price' => 1750000,
        'compare_at_price' => 2000000,
    ]);

    expect($product->formatted_price)->toBe('1.750.000₫')
        ->and($product->formatted_compare_at_price)->toBe('2.000.000₫');
});

it('returns correct UTF-8 strings for fallback album images', function () {
    $product = new Product([
        'name' => 'Ghế Sofa Bắc Âu',
        'attributes_json' => [
            'gallery' => ['products/sofa-1.jpg'],
        ],
    ]);

    $album = $product->album_images;

    expect($album)->toHaveCount(1)
        ->and($album[0]['tag'])->toBe('Góc Studio Sáng Tạo')
        ->and($album[0]['title'])->toBe('Ghế Sofa Bắc Âu — Góc Nhìn 1')
        ->and($album[0]['caption'])->toBe('Thiết kế tối giản kết hợp hoàn hảo trong không gian sống hiện đại.');
});
