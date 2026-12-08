<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        // Show the 5 newest active notices once Member 3's Announcement model is merged.
        $announcements = class_exists(\App\Models\Announcement::class)
            ? \App\Models\Announcement::with('author')->active()->latest()->take(5)->get()
            : collect();

        return view('dashboard', [
            'user' => $request->user(),
            'announcements' => $announcements,
        ]);
    }
}
