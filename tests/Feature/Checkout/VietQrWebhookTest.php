<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Payment\PaymentGatewayManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;

uses(RefreshDatabase::class);

beforeEach(function () {
    Config::set('services.banking.webhook_secret', 'test-vietqr-secret-key');
});

function createBankingOrder(array $overrides = []): Order
{
    return Order::create(array_merge([
        'order_number' => 'ORD-20261128-ABC123',
        'status' => OrderStatus::Pending,
        'payment_method' => 'banking',
        'payment_status' => 'unpaid',
        'payment_expires_at' => now()->addMinutes(15),
        'customer_name' => 'Nguyen Van A',
        'phone' => '0901234567',
        'address' => '123 Test St',
        'subtotal' => 250000,
        'discount_amount' => 0,
        'shipping_fee' => 0,
        'total_amount' => 250000,
    ], $overrides));
}

function signVietQrPayload(array $data, string $secret = 'test-vietqr-secret-key'): array
{
    ksort($data);
    $data['signature'] = hash_hmac('sha256', json_encode($data), $secret);

    return $data;
}

test('rejects vietqr webhook with invalid signature', function () {
    createBankingOrder();

    $this->postJson(route('webhooks.vietqr'), [
        'order_number' => 'ORD-20261128-ABC123',
        'transaction_id' => 'TXN-001',
        'amount' => 250000,
        'signature' => 'invalid-signature',
    ])->assertUnauthorized();
});

test('confirms pending banking order and logs history on valid hmac signature', function () {
    $order = createBankingOrder();

    $payload = signVietQrPayload([
        'description' => 'Thanh toan ORD-20261128-ABC123',
        'transaction_id' => 'TXN-VALID-001',
        'amount' => 250000,
    ]);

    $this->postJson(route('webhooks.vietqr'), $payload)
        ->assertOk()
        ->assertJson([
            'status' => 'ok',
            'order_number' => 'ORD-20261128-ABC123',
            'payment_status' => 'paid',
        ]);

    $order->refresh();
    expect($order->payment_status)->toBe('paid')
        ->and($order->payment_transaction_id)->toBe('TXN-VALID-001')
        ->and($order->paid_at)->not->toBeNull()
        ->and($order->status)->toBe(OrderStatus::Confirmed);

    expect($order->histories()->count())->toBe(1);
    expect($order->histories()->first()->new_status)->toBe(OrderStatus::Confirmed);
});

test('handles duplicate webhook callbacks idempotently without duplicate history', function () {
    $order = createBankingOrder();

    $payload = signVietQrPayload([
        'order_number' => 'ORD-20261128-ABC123',
        'transaction_id' => 'TXN-IDEMP-001',
        'amount' => 250000,
    ]);

    $this->postJson(route('webhooks.vietqr'), $payload)->assertOk();
    $this->postJson(route('webhooks.vietqr'), $payload)->assertOk();

    expect($order->fresh()->histories()->count())->toBe(1);
});

test('rejects transaction id already used by another order', function () {
    createBankingOrder([
        'order_number' => 'ORD-20261128-AAA111',
        'payment_status' => 'paid',
        'payment_transaction_id' => 'TXN-REUSED-999',
        'paid_at' => now(),
    ]);
    createBankingOrder(['order_number' => 'ORD-20261128-BBB222']);

    $payload = signVietQrPayload([
        'order_number' => 'ORD-20261128-BBB222',
        'transaction_id' => 'TXN-REUSED-999',
        'amount' => 250000,
    ]);

    $this->postJson(route('webhooks.vietqr'), $payload)
        ->assertStatus(422);
});

test('rejects underpaid vietqr webhook callback', function () {
    $order = createBankingOrder(['total_amount' => 500000]);

    $payload = signVietQrPayload([
        'order_number' => 'ORD-20261128-ABC123',
        'transaction_id' => 'TXN-UNDER-001',
        'amount' => 100000,
    ]);

    $this->postJson(route('webhooks.vietqr'), $payload)
        ->assertStatus(422);

    expect($order->fresh()->payment_status)->toBe('unpaid');
});

test('rejects vietqr webhook callback for cancelled order', function () {
    createBankingOrder(['status' => OrderStatus::Cancelled]);

    $payload = signVietQrPayload([
        'order_number' => 'ORD-20261128-ABC123',
        'transaction_id' => 'TXN-CANCEL-001',
        'amount' => 250000,
    ]);

    $this->postJson(route('webhooks.vietqr'), $payload)
        ->assertStatus(422);
});

test('PaymentGatewayManager throws exception for unsupported payment method', function () {
    $manager = app(PaymentGatewayManager::class);

    expect(fn () => $manager->driver('unknown_gateway'))
        ->toThrow(InvalidArgumentException::class, 'Unsupported payment method');
});
