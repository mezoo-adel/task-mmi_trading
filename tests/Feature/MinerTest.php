<?php

use App\Models\Miner;
use App\Models\MinerPoolChange;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests cannot create miners or change pools', function () {
    $miner = Miner::factory()->create();

    $this->post('/miners', [
        'name' => 'rack-01',
        'ip_address' => '10.0.0.1',
        'pool_url' => 'stratum+tcp://pool.example.com:3333',
        'worker_name' => 'rack-01.a',
    ])->assertRedirect('/login');

    $this->patch("/miners/{$miner->id}/pool", [
        'pool_url' => 'stratum+ssl://new.example.com:4444',
    ])->assertRedirect('/login');

    expect(MinerPoolChange::count())->toBe(0);
});

test('a user can create a miner', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/miners', [
            'name' => 'rack-01',
            'ip_address' => '10.0.0.1',
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
            'worker_name' => 'rack-01.a',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $miner = Miner::sole();
    expect($miner->user_id)->toBe($user->id)
        ->and($miner->pool_url)->toBe('stratum+tcp://pool.example.com:3333');
});

test('miner creation rejects invalid input', function (array $payload, string $field) {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from('/dashboard')
        ->post('/miners', $payload)
        ->assertSessionHasErrors($field);

    expect(Miner::count())->toBe(0);
})->with([
    'missing name' => [['ip_address' => '10.0.0.1', 'pool_url' => 'stratum+tcp://pool.example.com:3333', 'worker_name' => 'w.1'], 'name'],
    'invalid ip' => [['name' => 'r1', 'ip_address' => '999.999.1.1', 'pool_url' => 'stratum+tcp://pool.example.com:3333', 'worker_name' => 'w.1'], 'ip_address'],
    'http pool url' => [['name' => 'r1', 'ip_address' => '10.0.0.1', 'pool_url' => 'https://pool.example.com', 'worker_name' => 'w.1'], 'pool_url'],
    'missing worker' => [['name' => 'r1', 'ip_address' => '10.0.0.1', 'pool_url' => 'stratum+tcp://pool.example.com:3333'], 'worker_name'],
]);

test('miner creation ignores forged ownership', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)->post('/miners', [
        'name' => 'rack-01',
        'ip_address' => '10.0.0.1',
        'pool_url' => 'stratum+tcp://pool.example.com:3333',
        'worker_name' => 'rack-01.a',
        'user_id' => $other->id,
    ]);

    expect(Miner::sole()->user_id)->toBe($user->id);
});

test('a legitimate pool change records an audit row and preserves other fields', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create([
        'name' => 'rack-01',
        'ip_address' => '10.0.0.1',
        'pool_url' => 'stratum+tcp://old.example.com:3333',
        'worker_name' => 'rack-01.a',
    ]);

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
            'name' => 'forged-name',
            'worker_name' => 'forged-worker',
            'ip_address' => '1.2.3.4',
        ])
        ->assertRedirect(route('dashboard'));

    $miner->refresh();
    expect($miner->pool_url)->toBe('stratum+ssl://new.example.com:4444')
        ->and($miner->name)->toBe('rack-01')
        ->and($miner->worker_name)->toBe('rack-01.a')
        ->and($miner->ip_address)->toBe('10.0.0.1');

    $change = MinerPoolChange::sole();
    expect($change->miner_id)->toBe($miner->id)
        ->and($change->user_id)->toBe($user->id)
        ->and($change->old_pool_url)->toBe('stratum+tcp://old.example.com:3333')
        ->and($change->new_pool_url)->toBe('stratum+ssl://new.example.com:4444')
        ->and($change->ip_address)->toBe('127.0.0.1')
        ->and($change->created_at)->not->toBeNull();
});

test('a user cannot change the pool of another user miner', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for(User::factory())->create([
        'pool_url' => 'stratum+tcp://old.example.com:3333',
    ]);

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
        ])
        ->assertNotFound();

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://old.example.com:3333')
        ->and(MinerPoolChange::count())->toBe(0);
});

test('a missing miner returns 404', function () {
    $this->actingAs(User::factory()->create())
        ->patch('/miners/9999/pool', [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
        ])
        ->assertNotFound();
});

test('an unchanged pool url writes no audit row', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create([
        'pool_url' => 'stratum+tcp://same.example.com:3333',
    ]);

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+tcp://same.example.com:3333',
        ])
        ->assertRedirect(route('dashboard'));

    expect(MinerPoolChange::count())->toBe(0);
});

test('invalid pool urls are rejected', function (string $url) {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    $this->actingAs($user)
        ->from('/dashboard')
        ->patch("/miners/{$miner->id}/pool", ['pool_url' => $url])
        ->assertSessionHasErrors('pool_url');

    expect(MinerPoolChange::count())->toBe(0);
})->with([
    'https scheme' => ['https://pool.example.com'],
    'uppercase scheme' => ['STRATUM+TCP://pool.example.com:3333'],
    'credentials' => ['stratum+tcp://user:pass@pool.example.com:3333'],
    'path' => ['stratum+tcp://pool.example.com:3333/worker'],
    'query' => ['stratum+tcp://pool.example.com:3333?x=1'],
    'fragment' => ['stratum+tcp://pool.example.com:3333#x'],
    'bad ipv4' => ['stratum+tcp://999.1.1.1:3333'],
    'port zero' => ['stratum+tcp://pool.example.com:0'],
    'port too high' => ['stratum+tcp://pool.example.com:65536'],
    'embedded space' => ['stratum+tcp://pool .example.com:3333'],
]);

test('valid pool urls are accepted', function (string $url) {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create();

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", ['pool_url' => $url])
        ->assertSessionHasNoErrors();
})->with([
    'hostname with port' => ['stratum+tcp://pool.example.com:3333'],
    'ssl' => ['stratum+ssl://pool.example.com:443'],
    'ipv4' => ['stratum+tcp://192.168.0.10:3333'],
    'ipv6' => ['stratum+tcp://[2001:db8::1]:3333'],
    'ipv4-mapped ipv6' => ['stratum+tcp://[::ffff:192.0.2.1]:3333'],
    'trailing slash' => ['stratum+tcp://pool.example.com:3333/'],
    'no port' => ['stratum+tcp://pool.example.com'],
]);

test('pool updates are rate limited per account', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create([
        'pool_url' => 'stratum+tcp://pool.example.com:3333',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->actingAs($user)
            ->patch("/miners/{$miner->id}/pool", [
                'pool_url' => 'stratum+tcp://pool.example.com:3333',
            ])
            ->assertRedirect(route('dashboard'));
    }

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
        ])
        ->assertStatus(429);
});

test('pool update rate limits are isolated per account', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();
    $miner = Miner::factory()->for($user)->create([
        'pool_url' => 'stratum+tcp://pool.example.com:3333',
    ]);
    $otherMiner = Miner::factory()->for($other)->create([
        'pool_url' => 'stratum+tcp://other.example.com:3333',
    ]);

    for ($i = 0; $i < 6; $i++) {
        $this->actingAs($user)->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+tcp://pool.example.com:3333',
        ]);
    }

    $this->actingAs($other)
        ->patch("/miners/{$otherMiner->id}/pool", [
            'pool_url' => 'stratum+ssl://other-new.example.com:4444',
        ])
        ->assertRedirect(route('dashboard'));
});

test('a failed audit insert rolls back the miner update', function () {
    $user = User::factory()->create();
    $miner = Miner::factory()->for($user)->create([
        'pool_url' => 'stratum+tcp://old.example.com:3333',
    ]);

    MinerPoolChange::creating(fn () => throw new RuntimeException('forced audit failure'));

    $this->actingAs($user)
        ->patch("/miners/{$miner->id}/pool", [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
        ])
        ->assertStatus(500);

    expect($miner->fresh()->pool_url)->toBe('stratum+tcp://old.example.com:3333')
        ->and(MinerPoolChange::count())->toBe(0);
});

test('non-numeric miner ids do not reach the pool endpoint', function () {
    $this->actingAs(User::factory()->create())
        ->patch('/miners/not-a-number/pool', [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
        ])
        ->assertNotFound();
});

test('oversized numeric miner ids are rejected before lookup', function () {
    $user = User::factory()->create();
    Miner::factory()->for($user)->create();

    $this->actingAs($user)
        ->patch('/miners/99999999999999999999999999/pool', [
            'pool_url' => 'stratum+ssl://new.example.com:4444',
        ])
        ->assertNotFound();

    expect(MinerPoolChange::count())->toBe(0);
});
