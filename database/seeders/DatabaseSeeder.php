<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(DepartmentSeeder::class); // Member 2: departments must exist before users

        // Test accounts for development only. Never use these passwords in production.
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@teamboard.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        User::factory()->create([
            'name' => 'Test Employee',
            'email' => 'employee@teamboard.test',
            'password' => Hash::make('password'),
        ]);

        // Teammates: add one $this->call(YourSeeder::class); line each below.
        User::factory(20)->create(); // Member 2: demo staff for the directory
        $this->call(AnnouncementSeeder::class); // Member 3: demo notices
        $this->call(DocumentSeeder::class); // Member 4: demo documents
    }
}
