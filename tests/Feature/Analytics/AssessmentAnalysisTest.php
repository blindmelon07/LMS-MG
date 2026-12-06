<?php

use App\Models\Assessment;
use App\Models\Competency;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $assignment = TeachingAssignment::factory()->create([
        'section_id' => Section::factory()->create(['school_year_id' => SchoolYear::factory()->active()->create()->id])->id,
    ]);
    $this->teacher = $assignment->teacher;
    $this->assessment = Assessment::factory()->withItemResponses()->published()->create([
        'user_id' => $this->teacher->id,
        'section_id' => $assignment->section_id,
        'learning_area_id' => $assignment->learning_area_id,
        'total_items' => 2,
    ]);
});

test('the analysis page shows the summary, item analysis, and competency mastery', function () {
    $this->assessment->items()->update(['competency_id' => Competency::factory()->create()->id]);
    recordItemResult($this->assessment, [1, 2]);
    recordItemResult($this->assessment, [1]);

    $this->actingAs($this->teacher)
        ->get(route('assessments.analysis', $this->assessment))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('assessments/analysis')
            ->where('summary.mps', 75)
            ->has('results', 2)
            ->has('items', 2)
            ->where('competencies.0.mastery', 75)
        );
});

test('an assessment that records total scores only has no item or competency analysis', function () {
    $this->assessment->update(['records_item_responses' => false]);
    recordItemResult($this->assessment, [1]);

    $this->actingAs($this->teacher)
        ->get(route('assessments.analysis', $this->assessment))
        ->assertInertia(fn (Assert $page) => $page
            ->has('results', 1)
            ->where('items', [])
            ->where('competencies', [])
        );
});

test('a teacher who does not handle the class cannot view or export the analysis', function () {
    $outsider = User::factory()->teacher()->create();

    $this->actingAs($outsider)->get(route('assessments.analysis', $this->assessment))->assertForbidden();
    $this->actingAs($outsider)->get(route('assessments.analysis.export', [$this->assessment, 'report' => 'items']))->assertForbidden();
});

test('the item analysis is exported as CSV and the export is audited', function () {
    recordItemResult($this->assessment, [1]);

    $csv = $this->actingAs($this->teacher)
        ->get(route('assessments.analysis.export', [$this->assessment, 'report' => 'items']))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('Item,Competency,Correct,"Difficulty Index"')
        ->toContain('1,,1,1,"Very easy",,,Revise');

    $this->assertDatabaseHas('audit_logs', ['action' => 'report.exported', 'subject_id' => $this->assessment->id]);
});

test('an unknown report type cannot be exported', function () {
    $this->actingAs($this->teacher)
        ->get(route('assessments.analysis.export', [$this->assessment, 'report' => 'grades']))
        ->assertSessionHasErrors('report');
});
