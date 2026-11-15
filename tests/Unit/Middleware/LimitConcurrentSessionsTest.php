<?php

use App\Http\Middleware\LimitConcurrentSessions;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Session;

uses(RefreshDatabase::class);

it('revokes oldest session when concurrent sessions exceed maxSessions', function () {
    $customer = Customer::factory()->create([
        'active_sessions' => ['session-1', 'session-2', 'session-3', 'session-4', 'session-5'],
    ]);

    Auth::guard('customer')->setUser($customer);
    $currentSessionId = Session::getId();

    // Create a mock handler to verify destroy() is called for the oldest session ('session-1')
    $handler = Mockery::mock(SessionHandlerInterface::class);
    $handler->shouldReceive('destroy')
        ->once()
        ->with('session-1')
        ->andReturn(true);

    Session::setHandler($handler);

    $middleware = new LimitConcurrentSessions;
    $request = Request::create('/account/profile', 'GET');

    $response = $middleware->handle($request, function ($req) {
        return response('ok');
    });

    expect($response->getContent())->toBe('ok');

    $customer->refresh();
    expect($customer->active_sessions)->not->toContain('session-1')
        ->and($customer->active_sessions)->toContain($currentSessionId)
        ->and(count($customer->active_sessions))->toBe(5);
});

it('gracefully handles session deletion when sessions table exists', function () {
    // If sessions table exists, create a dummy record
    if (Schema::hasTable('sessions')) {
        DB::table('sessions')->insert([
            'id' => 'session-old',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);
    }

    $customer = Customer::factory()->create([
        'active_sessions' => ['session-old', 's2', 's3', 's4', 's5'],
    ]);

    Auth::guard('customer')->setUser($customer);
    Session::setId('s6');

    $middleware = new LimitConcurrentSessions;
    $request = Request::create('/account/profile', 'GET');

    $middleware->handle($request, fn ($req) => response('ok'));

    $customer->refresh();
    expect($customer->active_sessions)->not->toContain('session-old');

    if (Schema::hasTable('sessions')) {
        expect(DB::table('sessions')->where('id', 'session-old')->exists())->toBeFalse();
    }
});
