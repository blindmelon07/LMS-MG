<?php

namespace App\Http\Controllers\Analytics;

use App\Enums\MasteryLevel;
use App\Http\Controllers\Controller;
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
 * Mean percentage scores (MPS) of released assessments per section and learning area.
 */
class ClassPerformanceController extends Controller
{
    public function __construct(private AssessmentAnalytics $analytics) {}

    public function index(Request $request): Response
    {
        $visibleSections = $this->visibleSections($request);
        $filters = $this->filters($request, $visibleSections);
        $report = $this->report($visibleSections, $filters);

        return Inertia::render('analytics/class-performance', [
            ...$report,
            'filters' => $filters,
            'gradeLevels' => GradeLevel::query()
                ->whereIn('id', $visibleSections->pluck('grade_level_id')->unique()->all())
                ->orderBy('level')
                ->get(['id', 'name']),
            'threshold' => $this->analytics->masteryThreshold(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $visibleSections = $this->visibleSections($request);
        $filters = $this->filters($request, $visibleSections);
        $report = $this->report($visibleSections, $filters);

        Audit::record('report.exported', null, 'Exported a class performance report', ['filters' => $filters]);

        $rows = array_map(fn (array $section) => [
            $section['name'],
            ...array_map(fn (array $area) => $section['cells'][$area['id']] ?? null, $report['learningAreas']),
            $section['mps'],
            $section['mastery_level'],
        ], $report['sections']);

        $rows[] = [
            'All sections',
            ...array_map(fn (array $area) => $area['mps'], $report['learningAreas']),
            $report['overall']['mps'],
            $report['overall']['mastery_level'],
        ];

        return CsvDownload::make(
            'class-performance-'.now()->format('Y-m-d').'.csv',
            ['Section', ...array_map(fn (array $area) => $area['name'].' MPS', $report['learningAreas']), 'Overall MPS', 'Mastery Level'],
            $rows,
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
     * @param  Collection<int, Section>  $sections
     * @return array{grade_level_id: int|null, quarter: int|null}
     */
    private function filters(Request $request, Collection $sections): array
    {
        $validated = $request->validate([
            'grade_level_id' => ['nullable', 'integer', Rule::in($sections->pluck('grade_level_id')->all())],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
        ]);

        return [
            'grade_level_id' => isset($validated['grade_level_id']) ? (int) $validated['grade_level_id'] : null,
            'quarter' => isset($validated['quarter']) ? (int) $validated['quarter'] : null,
        ];
    }

    /**
     * Build the section × learning area MPS matrix with section, learning area, and overall MPS.
     *
     * @param  Collection<int, Section>  $visibleSections
     * @param  array{grade_level_id: int|null, quarter: int|null}  $filters
     * @return array{sections: array<int, array{id: int, name: string, cells: array<int, float>, mps: float|null, mastery_level: string|null, assessments: int}>, learningAreas: array<int, array{id: int, name: string, code: string|null, mps: float|null}>, overall: array{mps: float|null, mastery_level: string|null}}
     */
    private function report(Collection $visibleSections, array $filters): array
    {
        $sections = $visibleSections
            ->when($filters['grade_level_id'], fn (Collection $sections, int $gradeLevelId) => $sections->where('grade_level_id', $gradeLevelId))
            ->values();

        $rows = collect($this->analytics->classPerformance($sections->modelKeys(), $filters['quarter']));
        $mps = fn ($rows): ?float => $rows->sum('results') > 0 ? round($rows->sum('total_percentage') / $rows->sum('results'), 2) : null;
        $level = fn (?float $mps): ?string => $mps === null ? null : MasteryLevel::fromPercentage($mps)->label();

        $learningAreas = LearningArea::query()->orderBy('id')->get()->map(function (LearningArea $area) use ($rows, $mps) {
            return [
                'id' => $area->id,
                'name' => $area->name,
                'code' => $area->code,
                'mps' => $mps($rows->where('learning_area_id', $area->id)),
            ];
        });

        $overall = $mps($rows);

        return [
            'sections' => $sections->map(function (Section $section) use ($rows, $mps, $level) {
                $sectionRows = $rows->where('section_id', $section->id);
                $sectionMps = $mps($sectionRows);

                return [
                    'id' => $section->id,
                    'name' => $section->displayName(),
                    'cells' => $sectionRows->mapWithKeys(fn (array $row) => [
                        $row['learning_area_id'] => round($row['total_percentage'] / $row['results'], 2),
                    ])->all(),
                    'mps' => $sectionMps,
                    'mastery_level' => $level($sectionMps),
                    'assessments' => (int) $sectionRows->sum('assessments'),
                ];
            })->all(),
            'learningAreas' => $learningAreas->all(),
            'overall' => ['mps' => $overall, 'mastery_level' => $level($overall)],
        ];
    }
}
