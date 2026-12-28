<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'full_name' => fake()->name(), 'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(), 'password' => 'CampusDemo2026',
            'phone' => '0990000000', 'birth_date' => '1996-03-10',
            'role_id' => fn () => Role::firstOrCreate(['role_name' => 'Clerk'], ['level' => 'clerk'])->id,
            'department_id' => fn () => Department::firstOrCreate(['department_name' => 'User Management'], ['module' => 'users'])->id,
            'status' => 'active',
        ];
    }
}
