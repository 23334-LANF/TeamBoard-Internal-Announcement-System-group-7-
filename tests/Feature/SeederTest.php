<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Department;
use App\Models\Document;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Proves that a fresh install (php artisan migrate:fresh --seed) works and logs in.
 */
class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_creates_demo_data(): void
    {
        Storage::fake('local');

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(5, Department::count());
        $this->assertSame(22, User::count());
        $this->assertTrue(User::firstWhere('email', 'admin@teamboard.test')->isAdmin());
        $this->assertFalse(User::firstWhere('email', 'employee@teamboard.test')->isAdmin());
        $this->assertGreaterThanOrEqual(10, Announcement::count());
        $this->assertSame(3, Document::count());
        Document::all()->each(fn ($d) => Storage::assertExists($d->stored_path));
    }

    public function test_seeded_admin_can_log_in(): void
    {
        Storage::fake('local');
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => 'admin@teamboard.test', 'password' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }
}
