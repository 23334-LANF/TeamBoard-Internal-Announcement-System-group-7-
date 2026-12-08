<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentSeeder extends Seeder
{
    /**
     * A few small demo files that really exist on the private disk, so Download works after seeding.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@teamboard.test')->first() ?? User::factory()->admin()->create();
        $employee = User::where('email', 'employee@teamboard.test')->first() ?? User::factory()->create();

        $files = [
            [$admin, 'Staff handbook (summary)', 'staff-handbook.txt', 'text/plain',
                "TeamBoard staff handbook\n\n1. Working hours are 09:00 to 17:00.\n2. Book leave through HR.\n3. Report IT problems to the IT desk."],
            [$admin, 'Holiday calendar', 'holiday-calendar.txt', 'text/plain',
                "Company holidays\n\n1 January\n1 May\n25 December"],
            [$employee, 'Meeting notes: project kickoff', 'kickoff-notes.txt', 'text/plain',
                "Kickoff meeting\n\n- Goals agreed\n- Next meeting in two weeks"],
        ];

        foreach ($files as [$owner, $title, $name, $mime, $content]) {
            $path = 'documents/'.Str::random(40).'.txt';
            Storage::put($path, $content);

            $owner->documents()->create([
                'title' => $title,
                'description' => 'Demo document',
                'original_name' => $name,
                'stored_path' => $path,
                'mime_type' => $mime,
                'size' => strlen($content),
            ]);
        }
    }
}
