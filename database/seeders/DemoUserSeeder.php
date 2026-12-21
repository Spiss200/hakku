<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@hakku.test'],
            [
                'name' => 'Pengguna Demo HAKKU',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
    }
}
