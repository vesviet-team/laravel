<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('cancels expired unpaid orders and updates payment status to expired', function () {
    $product = Product::factory()->create(['stock' => 10]);

    $expiredOrder = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'payment_method' => 'banking',
        'payment_status' => 'unpaid',
        'payment_expires_at' => now()->subMinute(),
    ]);

    $validOrder = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'payment_method' => 'banking',
        'payment_status' => 'unpaid',
        'payment_expires_at' => now()->addHour(),
    ]);

    $codOrder = Order::factory()->create([
        'status' => OrderStatus::Pending,
        'payment_method' => 'cod',
        'payment_status' => 'unpaid',
        'payment_expires_at' => now()->subMinute(),
    ]);

    $this->artisan('orders:cancel-expired-unpaid')
        ->expectsOutputToContain('Found 1 expired unpaid order(s)')
        ->expectsOutputToContain('Successfully cancelled 1/1 expired orders.')
        ->assertSuccessful();

    expect($expiredOrder->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($expiredOrder->fresh()->payment_status)->toBe('expired')
        ->and($validOrder->fresh()->status)->toBe(OrderStatus::Pending)
        ->and($validOrder->fresh()->payment_status)->toBe('unpaid')
        ->and($codOrder->fresh()->status)->toBe(OrderStatus::Pending);
});
