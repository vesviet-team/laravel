<?php

use App\Services\Payment\Drivers\VietQrPaymentDriver;
use Illuminate\Support\Facades\Config;

beforeEach(function () {
    $this->driver = app(VietQrPaymentDriver::class);
});

it('returns false when webhook secret is empty or missing', function () {
    Config::set('services.banking.webhook_secret', null);

    $payload = [
        'order_number' => 'ORD-12345',
        'amount' => 500000,
        'token' => 'some-token',
    ];

    expect($this->driver->verifyCallback($payload))->toBeFalse();

    Config::set('services.banking.webhook_secret', '');
    expect($this->driver->verifyCallback($payload))->toBeFalse();
});

it('returns false when signature and token are both missing', function () {
    Config::set('services.banking.webhook_secret', 'test-secret-key-123');

    $payload = [
        'order_number' => 'ORD-12345',
        'amount' => 500000,
    ];

    expect($this->driver->verifyCallback($payload))->toBeFalse();
});

it('returns true when secure token matches webhook secret', function () {
    $secret = 'test-secret-key-123';
    Config::set('services.banking.webhook_secret', $secret);

    $payload = [
        'order_number' => 'ORD-12345',
        'amount' => 500000,
        'token' => $secret,
    ];

    expect($this->driver->verifyCallback($payload))->toBeTrue();
});

it('returns false when token does not match webhook secret', function () {
    Config::set('services.banking.webhook_secret', 'test-secret-key-123');

    $payload = [
        'order_number' => 'ORD-12345',
        'amount' => 500000,
        'token' => 'wrong-secret-token',
    ];

    expect($this->driver->verifyCallback($payload))->toBeFalse();
});

it('returns true when valid HMAC-SHA256 signature is provided over payload', function () {
    $secret = 'test-secret-key-123';
    Config::set('services.banking.webhook_secret', $secret);

    $data = [
        'order_id' => '1001',
        'amount' => 250000,
        'transaction_id' => 'TXN-9999',
    ];

    ksort($data);
    $signature = hash_hmac('sha256', json_encode($data), $secret);

    $payload = array_merge($data, ['signature' => $signature]);

    expect($this->driver->verifyCallback($payload))->toBeTrue();
});

it('returns true when valid HMAC-SHA256 signature is provided for data field', function () {
    $secret = 'test-secret-key-123';
    Config::set('services.banking.webhook_secret', $secret);

    $dataString = 'order_id=1001&amount=250000&status=success';
    $signature = hash_hmac('sha256', $dataString, $secret);

    $payload = [
        'data' => $dataString,
        'signature' => $signature,
    ];

    expect($this->driver->verifyCallback($payload))->toBeTrue();
});

it('returns false when HMAC signature is invalid or tampered', function () {
    $secret = 'test-secret-key-123';
    Config::set('services.banking.webhook_secret', $secret);

    $data = [
        'order_id' => '1001',
        'amount' => 250000,
        'signature' => 'invalid-hmac-signature-value',
    ];

    expect($this->driver->verifyCallback($data))->toBeFalse();
});
