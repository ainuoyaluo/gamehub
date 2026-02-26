<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Server>
 */
class ServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->word() . ' 服务器',
            'ip_address' => fake()->ipv4(),
            'environment' => fake()->randomElement(['dev', 'test', 'prod']),
            'ssh_port' => 22,
            'ssh_username' => 'root',
            'ssh_password' => 'password',
            'description' => fake()->sentence(),
            'bt_panel_url' => fake()->url(),
            'bt_panel_key' => fake()->uuid(),
            'status' => 'active',
        ];
    }
}
