<?php

namespace App\Policies;

use App\Models\Announcement;
use App\Models\User;

/**
 * Who may do what on the notice board (Member 3).
 * Laravel finds this policy automatically because of its name.
 */
class AnnouncementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Expired notices are only visible to their author and admins.
     */
    public function view(User $user, Announcement $announcement): bool
    {
        return ! $announcement->isExpired() || $this->update($user, $announcement);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Announcement $announcement): bool
    {
        return $user->id === $announcement->user_id || $user->isAdmin();
    }

    public function delete(User $user, Announcement $announcement): bool
    {
        return $this->update($user, $announcement);
    }

    public function pin(User $user, Announcement $announcement): bool
    {
        return $user->isAdmin();
    }
}
