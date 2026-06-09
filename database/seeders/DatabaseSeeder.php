<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Default super admin. Re-running the seeder won't create duplicates.
        User::updateOrCreate(
            ['email' => 'admin@wa-api.test'],
            [
                'name' => 'Admin',
                'password' => 'password123', // auto-hashed via the User 'hashed' cast
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );
    }
}
