<?php

use App\Models\Miner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

test('guests are redirected to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});

test('authenticated users can visit the dashboard', function () {
    $this->actingAs($user = User::factory()->create());

    $this->get('/dashboard')->assertOk();
});

test('out of range page redirects back to the dashboard', function () {
    $user = User::factory()->create();
    Miner::factory()->for($user)->create();

    $this->actingAs($user)
        ->get('/dashboard?page=99')
        ->assertRedirect(route('dashboard'));
});

test('dashboard shows only the owner miners and pool changes', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $own = Miner::factory()->for($user)->create(['name' => 'rack-01']);
    $foreign = Miner::factory()->for($other)->create(['name' => 'foreign-rig']);

    $own->poolChanges()->create([
        'user_id' => $user->id,
        'old_pool_url' => 'stratum+tcp://old.example.com:3333',
        'new_pool_url' => 'stratum+ssl://new.example.com:4444',
        'ip_address' => '127.0.0.1',
    ]);

    $foreign->poolChanges()->create([
        'user_id' => $other->id,
        'old_pool_url' => 'stratum+tcp://a.example.com:3333',
        'new_pool_url' => 'stratum+tcp://b.example.com:3333',
        'ip_address' => '127.0.0.1',
    ]);

    $this->actingAs($user)
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->has('miners.data', 1)
            ->where('miners.data.0.name', 'rack-01')
            ->has('miners.data.0', fn (Assert $miner) => $miner
                ->hasAll(['id', 'name', 'ip_address', 'pool_url', 'worker_name']))
            ->where('miners.current_page', 1)
            ->where('miners.last_page', 1)
            ->where('miners.total', 1)
            ->has('recentPoolChanges', 1)
            ->where('recentPoolChanges.0.miner_name', 'rack-01')
            ->where('recentPoolChanges.0.old_pool_url', 'stratum+tcp://old.example.com:3333')
            ->where('recentPoolChanges.0.new_pool_url', 'stratum+ssl://new.example.com:4444')
            ->has('recentPoolChanges.0.created_at')
        );
});
