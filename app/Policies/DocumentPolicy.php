<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Document sharing rules (Member 4). Every logged-in user can list, upload and download;
 * only the uploader or an admin can delete.
 */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $document): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->id === $document->user_id || $user->isAdmin();
    }
}
