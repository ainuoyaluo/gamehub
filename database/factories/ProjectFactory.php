<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->company() . ' 项目',
            'description' => fake()->sentence(),
            'git_repository' => 'https://github.com/' . fake()->userName() . '/' . fake()->slug(2) . '.git',
            'git_username' => fake()->userName(),
            'git_password' => fake()->password(),
            'type' => fake()->randomElement(['laravel', 'laravel-news', 'thinkphp', 'wordpress', 'static']),
            'deploy_config' => null,
            'deploy_script' => null,
            'update_script' => null,
            'delete_script' => null,
        ];
    }
}
