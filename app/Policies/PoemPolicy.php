<?php

namespace App\Policies;

use App\Models\Poem;
use App\Models\User;

/**
 * Ownership policy for poems: anyone may list poems or view a published
 * poem, any logged-in user may create one, but only the author may view
 * a draft, edit, delete, or restore it. The controller additionally
 * returns 404 (not 403) for a draft requested by a non-author, so draft
 * existence is not leaked; this policy is the defence-in-depth check
 * behind it.
 */
class PoemPolicy
{
    /**
     * Anyone can see the poem listing; draft filtering happens in the controller.
     */
    public function viewAny(?User $user): bool
    {
        return true;
    }

    /**
     * Anyone can view a published poem; a draft is author-only. This used
     * to return true unconditionally, so any future authorize('view')
     * check (or @can in a view) would have exposed drafts to everyone —
     * only the controller's 404 stood in the way.
     */
    public function view(?User $user, Poem $poem): bool
    {
        return $poem->is_published || $user?->id === $poem->user_id;
    }

    /**
     * Any logged-in user can write poems.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Only the poem's author can edit it.
     */
    public function update(User $user, Poem $poem): bool
    {
        return $user->id === $poem->user_id;
    }

    /**
     * Only the poem's author can delete (soft-delete) it.
     */
    public function delete(User $user, Poem $poem): bool
    {
        return $user->id === $poem->user_id;
    }

    /**
     * Only the poem's author can restore a soft-deleted poem.
     */
    public function restore(User $user, Poem $poem): bool
    {
        return $user->id === $poem->user_id;
    }

    /**
     * Only the poem's author can permanently delete it.
     */
    public function forceDelete(User $user, Poem $poem): bool
    {
        return $user->id === $poem->user_id;
    }
}
