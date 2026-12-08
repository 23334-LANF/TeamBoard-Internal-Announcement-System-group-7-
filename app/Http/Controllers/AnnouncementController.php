<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAnnouncementRequest;
use App\Http\Requests\UpdateAnnouncementRequest;
use App\Models\Announcement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Notice board (Member 3). Everyone can read and post; only the author or an admin
 * can edit/delete (AnnouncementPolicy); only admins can pin.
 */
class AnnouncementController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->validate([
            'category' => ['nullable', 'in:'.implode(',', array_keys(Announcement::CATEGORIES))],
        ])['category'] ?? null;

        $announcements = Announcement::with('author') // eager load: no N+1 queries
            ->active()
            ->when($category, fn ($q, $c) => $q->where('category', $c))
            ->orderByDesc('is_pinned') // pinned first
            ->latest()                 // then newest
            ->paginate(10)
            ->withQueryString();

        return view('announcements.index', [
            'announcements' => $announcements,
            'categories' => Announcement::CATEGORIES,
            'selectedCategory' => $category,
        ]);
    }

    public function create(): View
    {
        return view('announcements.create', [
            'announcement' => new Announcement(['category' => 'general']),
            'categories' => Announcement::CATEGORIES,
        ]);
    }

    public function store(StoreAnnouncementRequest $request): RedirectResponse
    {
        // The author is ALWAYS the logged-in user, never taken from the form
        $announcement = $request->user()->announcements()->create($request->validated());

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Announcement posted.');
    }

    public function show(Announcement $announcement): View
    {
        Gate::authorize('view', $announcement);
        $announcement->load('author');

        return view('announcements.show', ['announcement' => $announcement]);
    }

    public function edit(Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('announcements.edit', [
            'announcement' => $announcement,
            'categories' => Announcement::CATEGORIES,
        ]);
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        Gate::authorize('update', $announcement);
        $announcement->update($request->validated());

        return redirect()->route('announcements.show', $announcement)
            ->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $announcement->delete();

        return redirect()->route('announcements.index')
            ->with('status', 'Announcement deleted.');
    }

    /**
     * Admins only: pin or unpin. Works as a normal form POST or via fetch() (JSON).
     */
    public function togglePin(Request $request, Announcement $announcement): RedirectResponse|JsonResponse
    {
        Gate::authorize('pin', $announcement);

        $announcement->is_pinned = ! $announcement->is_pinned; // not mass-assignable, set directly
        $announcement->save();

        $message = $announcement->is_pinned ? 'Announcement pinned.' : 'Announcement unpinned.';

        if ($request->expectsJson()) {
            return response()->json(['pinned' => $announcement->is_pinned, 'message' => $message]);
        }

        return back()->with('status', $message);
    }
}
