<?php

namespace App\Policies;

use App\Models\Assessment;
use App\Models\User;

class AssessmentPolicy
{
    /**
     * Every staff member may open the assessment list; it is scoped per role.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Assessment $assessment): bool
    {
        return $user->hasSchoolWideAccess()
            || $this->owns($user, $assessment)
            || in_array($assessment->section_id, $user->handledSectionIds(), true);
    }

    /**
     * Administrators and teachers with at least one teaching assignment may create assessments.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->teachingAssignments()->exists();
    }

    /**
     * Whether the user may give an assessment in a specific section and learning area.
     */
    public function createFor(User $user, int $sectionId, int $learningAreaId): bool
    {
        return $user->isAdmin() || $user->teaches($sectionId, $learningAreaId);
    }

    /**
     * Editing the assessment and encoding scores is allowed until the assessment is closed.
     */
    public function update(User $user, Assessment $assessment): bool
    {
        return ! $assessment->isClosed() && ($user->isAdmin() || $this->owns($user, $assessment));
    }

    public function close(User $user, Assessment $assessment): bool
    {
        return $this->update($user, $assessment);
    }

    /**
     * Only an administrator may reopen a closed assessment.
     */
    public function reopen(User $user, Assessment $assessment): bool
    {
        return $assessment->isClosed() && $user->isAdmin();
    }

    public function delete(User $user, Assessment $assessment): bool
    {
        return $this->update($user, $assessment) && ! $assessment->results()->exists();
    }

    private function owns(User $user, Assessment $assessment): bool
    {
        return $assessment->user_id === $user->id;
    }
}
