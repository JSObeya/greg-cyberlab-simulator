<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SimulatorController;
use App\Models\Laboratory;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'labCount' => Laboratory::where('is_published', true)->count(),
        'laboratories' => Laboratory::where('is_published', true)
            ->orderBy('sort_order')
            ->get(['id', 'lab_code', 'title', 'difficulty', 'estimated_minutes']),
    ]);
})->name('welcome');

Route::middleware(['auth', 'role:super_admin,training_admin,instructor,trainee'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Laboratories & Simulator Workspace (isolated per trainee session)
    Route::get('/labs', [SimulatorController::class, 'index'])->name('labs.index');
    Route::post('/labs/{laboratory}/launch', [SimulatorController::class, 'launch'])->name('simulator.launch');
    Route::get('/simulator/sessions/{session}', [SimulatorController::class, 'workspace'])->name('simulator.workspace');

    Route::middleware('throttle:120,1')->group(function () {
        Route::post('/simulator/sessions/{session}/state', [SimulatorController::class, 'saveState'])->name('simulator.save-state');
        Route::post('/simulator/sessions/{session}/command', [SimulatorController::class, 'executeCommand'])->name('simulator.command');
        Route::post('/simulator/sessions/{session}/tool', [SimulatorController::class, 'runTool'])->name('simulator.tool');
        Route::post('/simulator/sessions/{session}/evidence', [SimulatorController::class, 'captureEvidence'])->name('simulator.evidence');
        Route::post('/simulator/sessions/{session}/worksheet', [SimulatorController::class, 'saveWorksheet'])->name('simulator.worksheet');
        Route::post('/simulator/sessions/{session}/reset', [SimulatorController::class, 'resetSession'])->name('simulator.reset');
        Route::post('/simulator/sessions/{session}/submit', [SimulatorController::class, 'submitSession'])->name('simulator.submit');
    });

    // Session PDF Report Export (Trainees own sessions + Instructors + Admins)
    Route::get('/reports/sessions/{session}/pdf', [ReportController::class, 'sessionPdf'])->name('reports.session.pdf');

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Instructor / Assessor & Administrator Assessment Review + Reporting
Route::middleware(['auth', 'role:super_admin,training_admin,instructor'])->group(function () {
    Route::get('/instructor/assessments', [InstructorController::class, 'index'])->name('instructor.assessments');
    Route::get('/instructor/sessions/{session}', [InstructorController::class, 'show'])->name('instructor.sessions.show');
    Route::post('/instructor/sessions/{session}/review', [InstructorController::class, 'submitReview'])->name('instructor.sessions.review');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
    Route::get('/reports/cohorts/{cohort}/broadsheet', [ReportController::class, 'broadsheet'])->name('reports.broadsheet');
    Route::get('/reports/cohorts/{cohort}/broadsheet/pdf', [ReportController::class, 'broadsheetPdf'])->name('reports.broadsheet.pdf');
});

// Super Administrator & Training Administrator Governance
Route::middleware(['auth', 'role:super_admin,training_admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/users', [AdminController::class, 'users'])->name('users.index');
    Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
    Route::put('/users/{user}', [AdminController::class, 'updateUser'])->name('users.update');
    Route::post('/users/{user}/approve', [AdminController::class, 'approveUser'])->name('users.approve');
    Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');

    Route::get('/curriculum', [AdminController::class, 'curriculum'])->name('curriculum.index');
    Route::post('/courses', [AdminController::class, 'storeCourse'])->name('courses.store');
    Route::post('/cohorts', [AdminController::class, 'storeCohort'])->name('cohorts.store');
    Route::post('/cohorts/{cohort}/enrol', [AdminController::class, 'enrolTrainee'])->name('cohorts.enrol');
    Route::post('/cohorts/{cohort}/assign-lab', [AdminController::class, 'assignLabToCohort'])->name('cohorts.assign-lab');
    Route::put('/laboratories/{laboratory}', [AdminController::class, 'updateLaboratory'])->name('laboratories.update');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
});

require __DIR__.'/auth.php';
