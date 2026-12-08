<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    /**
     * About 10 demo notices written by existing users. Run after the users are created.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@teamboard.test')->first() ?? User::factory()->admin()->create();
        $authors = User::inRandomOrder()->take(5)->get();

        Announcement::factory()->pinned()->for($admin, 'author')->create([
            'title' => 'Welcome to TeamBoard',
            'body' => "This is our new intranet.\nUse the notice board for company news, the directory to find colleagues, and Documents to share files.",
            'category' => 'general',
        ]);

        Announcement::factory()->for($admin, 'author')->create([
            'title' => 'IT maintenance this Saturday',
            'body' => 'Email and the VPN will be unavailable from 08:00 to 12:00 on Saturday.',
            'category' => 'it',
            'expires_at' => now()->addWeek(),
        ]);

        Announcement::factory(7)
            ->sequence(fn ($s) => ['created_at' => now()->subDays($s->index + 1)])
            ->recycle($authors)
            ->create();

        // One expired notice: hidden from the board by the active() scope
        Announcement::factory()->expired()->recycle($authors)->create(['title' => 'Old: summer party sign-up']);
    }
}
