<?php

namespace App\Policies;

use App\Models\LearningResource;
use App\Models\User;

/**
 * Learning materials are a shared school library: every staff member may
 * browse and download them, teachers and administrators contribute, and
 * only the uploader or an administrator may change or remove one.
 */
class LearningResourcePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, LearningResource $learningResource): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    public function update(User $user, LearningResource $learningResource): bool
    {
        return $user->isAdmin() || $learningResource->user_id === $user->id;
    }

    public function delete(User $user, LearningResource $learningResource): bool
    {
        return $this->update($user, $learningResource);
    }
}
