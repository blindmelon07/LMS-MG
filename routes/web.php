<?php

use App\Http\Controllers\Admin\LearningAreaController;
use App\Http\Controllers\Admin\SchoolYearController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Analytics\ClassPerformanceController;
use App\Http\Controllers\Analytics\CompetencyAnalysisController;
use App\Http\Controllers\Analytics\LearnerReportController;
use App\Http\Controllers\Assessments\AssessmentAnalysisController;
use App\Http\Controllers\Assessments\AssessmentController;
use App\Http\Controllers\Assessments\AssessmentItemController;
use App\Http\Controllers\Assessments\AssessmentScoreController;
use App\Http\Controllers\Assessments\AssessmentStatusController;
use App\Http\Controllers\Assessments\CompetencyController;
use App\Http\Controllers\Auth\ChangeTemporaryPasswordController;
use App\Http\Controllers\Learners\LearnerController;
use App\Http\Controllers\Learners\LearnerExportController;
use App\Http\Controllers\Learners\LearnerImportController;
use App\Http\Controllers\Resources\LearningResourceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('password/change', [ChangeTemporaryPasswordController::class, 'edit'])->name('password.change');
    Route::put('password/change', [ChangeTemporaryPasswordController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('password.change.update');

    Route::inertia('dashboard', 'dashboard')->name('dashboard');

    Route::get('learners/export', LearnerExportController::class)->name('learners.export');
    Route::get('learners/import', [LearnerImportController::class, 'create'])->name('learners.import');
    Route::post('learners/import', [LearnerImportController::class, 'store'])->name('learners.import.store');
    Route::get('learners/import/template', [LearnerImportController::class, 'template'])->name('learners.import.template');
    Route::resource('learners', LearnerController::class)->except('destroy');

    Route::resource('competencies', CompetencyController::class)->only(['index', 'store', 'update', 'destroy']);

    Route::resource('assessments', AssessmentController::class);
    Route::put('assessments/{assessment}/items', [AssessmentItemController::class, 'update'])->name('assessments.items.update');
    Route::get('assessments/{assessment}/scores', [AssessmentScoreController::class, 'edit'])->name('assessments.scores.edit');
    Route::put('assessments/{assessment}/scores', [AssessmentScoreController::class, 'update'])->name('assessments.scores.update');
    Route::patch('assessments/{assessment}/status', [AssessmentStatusController::class, 'update'])->name('assessments.status.update');
    Route::get('assessments/{assessment}/analysis', [AssessmentAnalysisController::class, 'show'])->name('assessments.analysis');
    Route::get('assessments/{assessment}/analysis/export', [AssessmentAnalysisController::class, 'export'])->name('assessments.analysis.export');

    Route::get('learning-resources/{learning_resource}/download', [LearningResourceController::class, 'download'])->name('learning-resources.download');
    Route::get('learning-resources/{learning_resource}/preview', [LearningResourceController::class, 'preview'])->name('learning-resources.preview');
    Route::resource('learning-resources', LearningResourceController::class)->except('show');

    Route::prefix('analytics')->name('analytics.')->group(function () {
        Route::get('class-performance', [ClassPerformanceController::class, 'index'])->name('class-performance');
        Route::get('class-performance/export', [ClassPerformanceController::class, 'export'])->name('class-performance.export');
        Route::get('competencies', [CompetencyAnalysisController::class, 'index'])->name('competencies');
        Route::get('competencies/export', [CompetencyAnalysisController::class, 'export'])->name('competencies.export');
        Route::get('learners/{learner}', LearnerReportController::class)->name('learners.show');
    });

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
        Route::post('users/{user}/resend-credentials', [UserController::class, 'resendCredentials'])
            ->middleware('throttle:5,1')
            ->name('users.resend-credentials');

        Route::get('school-years', [SchoolYearController::class, 'index'])->name('school-years.index');
        Route::post('school-years', [SchoolYearController::class, 'store'])->name('school-years.store');
        Route::put('school-years/{schoolYear}', [SchoolYearController::class, 'update'])->name('school-years.update');
        Route::patch('school-years/{schoolYear}/activate', [SchoolYearController::class, 'activate'])->name('school-years.activate');

        Route::resource('sections', SectionController::class)->except(['create', 'edit']);
        Route::post('sections/{section}/teaching-assignments', [TeachingAssignmentController::class, 'store'])->name('teaching-assignments.store');
        Route::delete('teaching-assignments/{teachingAssignment}', [TeachingAssignmentController::class, 'destroy'])->name('teaching-assignments.destroy');

        Route::resource('learning-areas', LearningAreaController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

require __DIR__.'/settings.php';
