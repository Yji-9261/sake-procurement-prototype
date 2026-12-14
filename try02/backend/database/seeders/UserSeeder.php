<?php

namespace Database\Seeders;

use App\Models\User;
use Hash;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => '鈴木健太',
            'email' => 'suzuki@example.com',
            'password' => Hash::make('password'),
        ]);
    }
}
