<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $bootstrapUser = config('admin.bootstrap_user');

        User::query()->updateOrCreate(
            ['email' => $bootstrapUser['email']],
            [
                'name' => $bootstrapUser['name'],
                'password' => $bootstrapUser['password'],
                'is_admin' => true,
            ],
        );
    }
}
