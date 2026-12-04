<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    config([
        'services.workos.client_id' => 'client_test_123',
        'services.workos.secret' => 'sk_test_123',
        'services.workos.redirect_url' => 'http://localhost:8000/authenticate',
    ]);
});

test('register redirects to the hosted sign-up authorization url', function () {
    $response = $this->get('/register');

    $response->assertRedirect();

    $location = $response->headers->get('Location');
    expect($location)->toContain('client_id=client_test_123')
        ->and($location)->toContain('screen_hint=sign-up')
        ->and($location)->toContain('redirect_uri='.urlencode('http://localhost:8000/authenticate'));
});

test('authenticate rejects a missing state before any code exchange', function () {
    $this->get('/authenticate?code=fake-code')->assertForbidden();
});

test('authenticate rejects malformed and mismatched state', function (string $sessionState, ?string $queryState) {
    $this->withSession(['state' => $sessionState]);

    $this->get('/authenticate?code=fake-code'.($queryState === null ? '' : '&state='.urlencode($queryState)))
        ->assertForbidden();

    expect(session('state'))->not->toBeNull();
})->with([
    'malformed query state' => [json_encode(['state' => 'abc123']), 'not-json{'],
    'mismatched state' => [json_encode(['state' => 'abc123']), json_encode(['state' => 'def456'])],
    'empty query token' => [json_encode(['state' => 'abc123']), json_encode(['state' => ''])],
    'missing query state' => [json_encode(['state' => 'abc123']), null],
    'empty session token' => [json_encode(['state' => '']), json_encode(['state' => ''])],
]);

test('authenticate rejects an array state query before any code exchange', function () {
    $this->withSession(['state' => json_encode(['state' => 'abc123'])]);

    $this->get('/authenticate?code=fake-code&state[0]='.urlencode(json_encode(['state' => 'abc123'])))
        ->assertForbidden();

    expect(session('state'))->not->toBeNull();
});

test('authenticated users cannot hit guest routes', function () {
    $this->actingAs(User::factory()->create())
        ->get('/register')
        ->assertRedirect();
});
