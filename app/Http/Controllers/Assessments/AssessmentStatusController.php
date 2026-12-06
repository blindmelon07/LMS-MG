<?php

namespace App\Http\Controllers\Assessments;

use App\Enums\AssessmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AssessmentStatusController extends Controller
{
    /**
     * Publish, close (lock results) or reopen an assessment.
     */
    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        $status = AssessmentStatus::from($request->validate([
            'status' => ['required', Rule::enum(AssessmentStatus::class)],
        ])['status']);

        Gate::authorize(match ($status) {
            AssessmentStatus::Closed => 'close',
            default => $assessment->isClosed() ? 'reopen' : 'update',
        }, $assessment);

        $previous = $assessment->status;
        $assessment->update(['status' => $status]);

        Audit::record('assessment.status_changed', $assessment, "Changed status of {$assessment->title} from {$previous->value} to {$status->value}");

        Inertia::flash('toast', ['type' => 'success', 'message' => match ($status) {
            AssessmentStatus::Published => __('Assessment published. Its results now appear in the analytics.'),
            AssessmentStatus::Closed => __('Assessment closed. Results are now locked.'),
            AssessmentStatus::Draft => __('Assessment moved back to draft.'),
        }]);

        return back();
    }
}
