<?php

namespace Database\Factories;

use App\Models\Miner;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Miner>
 */
class MinerFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->unique()->bothify('miner-##??'),
            'ip_address' => fake()->ipv4(),
            'pool_url' => 'stratum+tcp://'.fake()->domainName().':3333',
            'worker_name' => fake()->bothify('worker.##??'),
        ];
    }
}
