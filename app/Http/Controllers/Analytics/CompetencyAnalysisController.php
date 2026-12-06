<?php

namespace App\Http\Controllers\Analytics;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\Section;
use App\Services\Analytics\AssessmentAnalytics;
use App\Support\Audit;
use App\Support\CsvDownload;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Competency mastery across the released assessments of a learning area and
 * grade level, optionally narrowed to one section or quarter.
 */
class CompetencyAnalysisController extends Controller
{
    public function __construct(private AssessmentAnalytics $analytics) {}

    public function index(Request $request): Response
    {
        $sections = $this->visibleSections($request);
        $filters = $this->filters($request, $sections);
        $assessments = $this->assessments($filters, $sections);

        return Inertia::render('analytics/competencies', [
            'filters' => $filters,
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
            'gradeLevels' => GradeLevel::query()
                ->whereIn('id', $sections->pluck('grade_level_id')->unique()->all())
                ->orderBy('level')
                ->get(['id', 'name']),
            'sections' => $sections->map(fn (Section $section) => [
                'id' => $section->id,
                'name' => $section->displayName(),
                'grade_level_id' => $section->grade_level_id,
            ])->values(),
            'assessments' => $assessments->map(fn (Assessment $assessment) => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'section' => $assessment->section->displayName(),
                'quarter' => $assessment->quarter,
                'scheduled_on' => $assessment->scheduled_on?->toDateString(),
            ])->values(),
            'competencies' => $assessments->isEmpty() ? [] : $this->analytics->competencyMastery($assessments->modelKeys()),
            'threshold' => $this->analytics->masteryThreshold(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $sections = $this->visibleSections($request);
        $filters = $this->filters($request, $sections);
        $assessments = $this->assessments($filters, $sections);
        $competencies = $assessments->isEmpty() ? [] : $this->analytics->competencyMastery($assessments->modelKeys());

        Audit::record('report.exported', null, 'Exported a competency analysis report', ['filters' => $filters]);

        return CsvDownload::make(
            'competency-analysis-'.now()->format('Y-m-d').'.csv',
            ['Code', 'Competency', 'Quarter', 'Items', 'Learners Assessed', 'Mastery (%)', 'Mastery Level', 'Least Mastered', 'Learners Below Threshold', 'Names'],
            array_map(fn (array $competency) => [
                $competency['code'],
                $competency['description'],
                $competency['quarter'],
                $competency['items'],
                $competency['learners_assessed'],
                $competency['mastery'],
                $competency['mastery_level'],
                $competency['is_least_mastered'] ? 'Yes' : 'No',
                count($competency['learners_below']),
                implode('; ', array_column($competency['learners_below'], 'name')),
            ], $competencies),
        );
    }

    /**
     * @return Collection<int, Section>
     */
    private function visibleSections(Request $request): Collection
    {
        return Section::query()
            ->visibleTo($request->user())
            ->with('gradeLevel')
            ->get()
            ->sortBy(fn (Section $section) => [$section->gradeLevel->level, $section->name])
            ->values();
    }

    /**
     * Validated filters; the learning area and grade level default to those
     * of the latest released assessment the user can see.
     *
     * @param  Collection<int, Section>  $sections
     * @return array{learning_area_id: int|null, grade_level_id: int|null, section_id: int|null, quarter: int|null}
     */
    private function filters(Request $request, Collection $sections): array
    {
        $validated = $request->validate([
            'learning_area_id' => ['nullable', 'integer', 'exists:learning_areas,id'],
            'grade_level_id' => ['nullable', 'integer', Rule::in($sections->pluck('grade_level_id')->all())],
            'section_id' => ['nullable', 'integer', Rule::in($sections->modelKeys())],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
        ]);

        $filters = [
            'learning_area_id' => isset($validated['learning_area_id']) ? (int) $validated['learning_area_id'] : null,
            'grade_level_id' => isset($validated['grade_level_id']) ? (int) $validated['grade_level_id'] : null,
            'section_id' => isset($validated['section_id']) ? (int) $validated['section_id'] : null,
            'quarter' => isset($validated['quarter']) ? (int) $validated['quarter'] : null,
        ];

        if ($filters['section_id'] !== null) {
            $filters['grade_level_id'] = $sections->firstWhere('id', $filters['section_id'])?->grade_level_id;
        }

        if ($filters['learning_area_id'] === null || $filters['grade_level_id'] === null) {
            $latest = Assessment::query()
                ->released()
                ->where('records_item_responses', true)
                ->whereIn('section_id', $sections->modelKeys())
                ->with('section')
                ->latest('scheduled_on')
                ->latest('id')
                ->first();

            $filters['learning_area_id'] ??= $latest?->learning_area_id;
            $filters['grade_level_id'] ??= $latest?->section->grade_level_id;
        }

        return $filters;
    }

    /**
     * Released assessments with per-item responses that match the filters.
     *
     * @param  array{learning_area_id: int|null, grade_level_id: int|null, section_id: int|null, quarter: int|null}  $filters
     * @param  Collection<int, Section>  $sections
     * @return Collection<int, Assessment>
     */
    private function assessments(array $filters, Collection $sections): Collection
    {
        if ($filters['learning_area_id'] === null || $filters['grade_level_id'] === null) {
            return new Collection;
        }

        $sectionIds = $sections
            ->where('grade_level_id', $filters['grade_level_id'])
            ->when($filters['section_id'], fn (Collection $sections, int $sectionId) => $sections->where('id', $sectionId))
            ->modelKeys();

        return Assessment::query()
            ->released()
            ->where('records_item_responses', true)
            ->where('learning_area_id', $filters['learning_area_id'])
            ->whereIn('section_id', $sectionIds)
            ->when($filters['quarter'], fn ($query, int $quarter) => $query->where('quarter', $quarter))
            ->with('section.gradeLevel')
            ->orderBy('scheduled_on')
            ->get();
    }
}
