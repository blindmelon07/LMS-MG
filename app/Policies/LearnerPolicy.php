<?php

namespace App\Policies;

use App\Models\Learner;
use App\Models\Section;
use App\Models\User;

class LearnerPolicy
{
    /**
     * Any staff member may list learners; the list itself is scoped per role.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Learner $learner): bool
    {
        if ($user->hasSchoolWideAccess()) {
            return true;
        }

        return $learner->enrollments()->whereIn('section_id', $user->handledSectionIds())->exists();
    }

    /**
     * Administrators and class advisers may encode learner profiles.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->advisorySections()->exists();
    }

    /**
     * Whether the user may enroll learners into the given section.
     */
    public function enrollIn(User $user, Section $section): bool
    {
        return $user->isAdmin() || $user->isAdviserOf($section);
    }

    public function update(User $user, Learner $learner): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        $section = $learner->currentEnrollment?->section;

        return $section !== null && $user->isAdviserOf($section);
    }

    public function import(User $user): bool
    {
        return $user->isAdmin();
    }
}
