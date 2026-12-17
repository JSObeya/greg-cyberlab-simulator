<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\Ctf\CtfChallengeController;
use App\Http\Controllers\CyberChef\CyberChefLaboratoryController;
use App\Http\Controllers\CyberChefLabController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExamCentre\ExamBuilderController;
use App\Http\Controllers\ExamCentre\ExamDeliveryController;
use App\Http\Controllers\ExamCentre\ExamMonitorAndReportingController;
use App\Http\Controllers\ExamCentre\ExamQuestionBankController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\Lms\LmsAssessmentController;
use App\Http\Controllers\Lms\LmsCourseController;
use App\Http\Controllers\Lms\LmsDashboardController;
use App\Http\Controllers\Lms\LmsEngagementController;
use App\Http\Controllers\Portfolio\DigitalEvidencePortfolioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SandboxLabController;
use App\Http\Controllers\SimulatorController;
use App\Http\Controllers\Soc\SocIncidentAndAssessmentController;
use App\Http\Controllers\Soc\SocOperationsController;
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

// Public / Local LAN Certificate QR Verification Page
Route::get('/verify-certificate/{token}', [LmsEngagementController::class, 'verifyCertificate'])->name('lms.certificates.verify');

Route::middleware(['auth', 'role:super_admin,training_admin,instructor,trainee'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/analytics/export/{format}', [AnalyticsController::class, 'export'])->name('analytics.export');

    // Laboratories & Simulator Workspace (isolated per trainee session)
    Route::get('/labs', [SimulatorController::class, 'index'])->name('labs.index');
    Route::post('/labs/{laboratory}/launch', [SimulatorController::class, 'launch'])->name('simulator.launch');
    Route::get('/simulator/sessions/{session}', [SimulatorController::class, 'workspace'])->name('simulator.workspace');

    // Independent Trainee Sandbox Labs (Build-Your-Own Custom Topologies — ungraded & strictly isolated)
    Route::get('/sandbox', [SandboxLabController::class, 'index'])->name('sandbox.index');
    Route::post('/sandbox', [SandboxLabController::class, 'store'])->name('sandbox.store');
    Route::patch('/sandbox/{session}', [SandboxLabController::class, 'update'])->name('sandbox.update');
    Route::post('/sandbox/{session}/duplicate', [SandboxLabController::class, 'duplicate'])->name('sandbox.duplicate');
    Route::delete('/sandbox/{session}', [SandboxLabController::class, 'destroy'])->name('sandbox.destroy');
    Route::post('/sandbox/{session}/portfolio', [SandboxLabController::class, 'exportToPortfolio'])->name('sandbox.portfolio');

    Route::middleware('throttle:120,1')->group(function () {
        Route::post('/simulator/sessions/{session}/state', [SimulatorController::class, 'saveState'])->name('simulator.save-state');
        Route::post('/simulator/sessions/{session}/command', [SimulatorController::class, 'executeCommand'])->name('simulator.command');
        Route::post('/simulator/sessions/{session}/tool', [SimulatorController::class, 'runTool'])->name('simulator.tool');
        Route::post('/simulator/sessions/{session}/evidence', [SimulatorController::class, 'captureEvidence'])->name('simulator.evidence');
        Route::post('/simulator/sessions/{session}/worksheet', [SimulatorController::class, 'saveWorksheet'])->name('simulator.worksheet');
        Route::post('/simulator/sessions/{session}/reset', [SimulatorController::class, 'resetSession'])->name('simulator.reset');
        Route::post('/simulator/sessions/{session}/submit', [SimulatorController::class, 'submitSession'])->name('simulator.submit');
    });

    // CyberChef Laboratory Module (Official GCHQ CyberChef v10.19.4 + 13 Submenus + 15 Guided Exercises)
    Route::get('/cyberchef', [CyberChefLabController::class, 'index'])->name('cyberchef.index');
    Route::get('/cyberchef/dashboard', [CyberChefLaboratoryController::class, 'dashboard'])->name('cyberchef.dashboard');
    Route::get('/cyberchef/workspace', [CyberChefLaboratoryController::class, 'freeWorkspace'])->name('cyberchef.free-workspace');
    Route::post('/cyberchef/handoff', [CyberChefLaboratoryController::class, 'crossModuleHandoff'])->name('cyberchef.handoff');
    Route::get('/cyberchef/recipes', [CyberChefLaboratoryController::class, 'recipeLibrary'])->name('cyberchef.recipes.index');
    Route::get('/cyberchef/saved-recipes', [CyberChefLaboratoryController::class, 'recipeLibrary'])->name('cyberchef.saved-recipes.index');
    Route::post('/cyberchef/saved-recipes', [CyberChefLaboratoryController::class, 'storeSavedRecipe'])->name('cyberchef.saved-recipes.store');
    Route::delete('/cyberchef/saved-recipes/{savedRecipe}', [CyberChefLaboratoryController::class, 'deleteSavedRecipe'])->name('cyberchef.saved-recipes.destroy');
    Route::get('/cyberchef/domain/{domain}', [CyberChefLaboratoryController::class, 'domainTrack'])
        ->whereIn('domain', ['encoding', 'cryptography', 'forensics', 'threat-intel'])
        ->name('cyberchef.domain');
    Route::get('/cyberchef/assessments', [CyberChefLaboratoryController::class, 'assessmentsAndResults'])->name('cyberchef.assessments.index');
    Route::get('/cyberchef/worksheets', [CyberChefLaboratoryController::class, 'assessmentsAndResults'])->name('cyberchef.worksheets.index');
    Route::get('/cyberchef/results', [CyberChefLaboratoryController::class, 'assessmentsAndResults'])->name('cyberchef.results.index');

    Route::post('/cyberchef/{laboratory}/launch', [CyberChefLabController::class, 'launch'])->name('cyberchef.launch');
    Route::get('/cyberchef/sessions/{session}', [CyberChefLabController::class, 'workspace'])->name('cyberchef.workspace');
    Route::get('/cyberchef/sessions/{session}/artifacts/{artifactKey}', [CyberChefLabController::class, 'downloadArtifact'])->name('cyberchef.artifact');

    Route::middleware('throttle:120,1')->group(function () {
        Route::post('/cyberchef/sessions/{session}/execute', [CyberChefLabController::class, 'executeRecipe'])->name('cyberchef.execute');
        Route::post('/cyberchef/sessions/{session}/evidence', [CyberChefLabController::class, 'captureEvidence'])->name('cyberchef.evidence');
        Route::post('/cyberchef/sessions/{session}/worksheet', [CyberChefLabController::class, 'saveWorksheet'])->name('cyberchef.worksheet');
        Route::post('/cyberchef/sessions/{session}/reset', [CyberChefLabController::class, 'resetSession'])->name('cyberchef.reset');
        Route::post('/cyberchef/sessions/{session}/submit', [CyberChefLabController::class, 'submitSession'])->name('cyberchef.submit');
    });

    // Session PDF Report Export (Trainees own sessions + Instructors + Admins)
    Route::get('/reports/sessions/{session}/pdf', [ReportController::class, 'sessionPdf'])->name('reports.session.pdf');

    // Cybersecurity LMS — Authenticated Learner & Staff Routes
    Route::prefix('lms')->name('lms.')->group(function () {
        Route::get('/dashboard', [LmsDashboardController::class, 'dashboard'])->name('dashboard');
        Route::get('/catalogue', [LmsDashboardController::class, 'catalogue'])->name('catalogue');
        Route::get('/my-courses', [LmsDashboardController::class, 'catalogue'])->name('my-courses');
        Route::post('/courses/{course}/enrol-self', [LmsDashboardController::class, 'selfEnrol'])->name('courses.enrol-self');
        Route::get('/pathways', [LmsDashboardController::class, 'pathways'])->name('pathways');
        Route::get('/lessons', [LmsDashboardController::class, 'lessonsIndex'])->name('lessons.index');
        Route::post('/notifications/{notification}/read', [LmsDashboardController::class, 'markNotificationRead'])->name('notifications.read');

        Route::get('/courses/{course}/learn', [LmsCourseController::class, 'viewCourse'])->name('courses.view');
        Route::post('/lessons/{lesson}/progress', [LmsCourseController::class, 'updateLessonProgress'])->name('lessons.progress');

        Route::get('/resources', [LmsEngagementController::class, 'resourcesIndex'])->name('resources.index');
        Route::get('/resources/{resource}/download', [LmsEngagementController::class, 'downloadResource'])->name('resources.download');

        Route::get('/assignments', [LmsAssessmentController::class, 'assignmentsIndex'])->name('assignments.index');
        Route::post('/assignments/{assignment}/submit', [LmsAssessmentController::class, 'submitAssignment'])->name('assignments.submit');
        Route::get('/assignments/submissions/{submission}/download', [LmsAssessmentController::class, 'downloadSubmissionFile'])->name('assignments.submissions.download');

        Route::get('/quizzes', [LmsAssessmentController::class, 'quizzesIndex'])->name('quizzes.index');
        Route::post('/quizzes/{quiz}/attempt', [LmsAssessmentController::class, 'submitQuizAttempt'])->name('quizzes.attempt');

        Route::get('/discussions', [LmsEngagementController::class, 'discussionsIndex'])->name('discussions.index');
        Route::post('/discussions/threads', [LmsEngagementController::class, 'storeThread'])->name('discussions.threads.store');
        Route::post('/discussions/threads/{thread}/reply', [LmsEngagementController::class, 'replyThread'])->name('discussions.threads.reply');
        Route::post('/discussions/threads/{thread}/action', [LmsEngagementController::class, 'toggleThreadAction'])->name('discussions.threads.action');

        Route::get('/attendance', [LmsEngagementController::class, 'attendanceIndex'])->name('attendance.index');
        Route::get('/gradebook', [LmsAssessmentController::class, 'gradebookIndex'])->name('gradebook.index');

        Route::get('/competencies', [LmsAssessmentController::class, 'competenciesIndex'])->name('competencies.index');
        Route::post('/competencies/{competency}/evidence', [LmsAssessmentController::class, 'submitCompetencyEvidence'])->name('competencies.evidence');

        Route::get('/certificates', [LmsEngagementController::class, 'certificatesIndex'])->name('certificates.index');
    });

    // Examination Centre — Candidate & Authenticated Routes
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::get('/dashboard', [ExamDeliveryController::class, 'dashboard'])->name('dashboard');
        Route::get('/schedules', [ExamDeliveryController::class, 'dashboard'])->name('schedules');
        Route::get('/practice', [ExamDeliveryController::class, 'dashboard'])->name('practice');
        Route::get('/practical', [ExamDeliveryController::class, 'dashboard'])->name('practical');
        Route::get('/cyberchef', [ExamDeliveryController::class, 'dashboard'])->name('cyberchef');
        Route::post('/{examination}/start', [ExamDeliveryController::class, 'startExam'])->name('start');
        Route::get('/attempts/{attempt}/take', [ExamDeliveryController::class, 'takeAttempt'])->name('attempts.take');
        Route::post('/attempts/{attempt}/autosave', [ExamDeliveryController::class, 'autosave'])->middleware('throttle:120,1')->name('attempts.autosave');
        Route::post('/attempts/{attempt}/heartbeat', [ExamDeliveryController::class, 'heartbeat'])->middleware('throttle:120,1')->name('attempts.heartbeat');
        Route::post('/attempts/{attempt}/questions/{attemptQuestion}/launch-lab', [ExamDeliveryController::class, 'launchPracticalTask'])->name('attempts.launch-lab');
        Route::post('/attempts/{attempt}/submit', [ExamDeliveryController::class, 'submitAttempt'])->name('attempts.submit');
        Route::get('/results', [ExamMonitorAndReportingController::class, 'resultsAndBroadsheets'])->name('results');
    });

    // Virtual Security Operations Centre (Virtual SOC) — Authenticated Analyst & Staff Routes
    Route::prefix('soc')->name('soc.')->group(function () {
        Route::get('/dashboard', [SocOperationsController::class, 'dashboard'])->name('dashboard');
        Route::get('/assets', [SocOperationsController::class, 'assets'])->name('assets.index');
        Route::post('/sessions/{session}/assets/{asset}/action', [SocOperationsController::class, 'assetAction'])->name('assets.action');

        Route::get('/events', [SocOperationsController::class, 'workspace'])->name('events.index');
        Route::get('/alerts', [SocOperationsController::class, 'workspace'])->name('alerts.index');
        Route::get('/incidents', [SocOperationsController::class, 'workspace'])->name('incidents.index');
        Route::get('/threat-intel', [SocOperationsController::class, 'workspace'])->name('threat-intel.index');
        Route::get('/workspace', [SocOperationsController::class, 'workspace'])->name('workspace');
        Route::get('/evidence', [SocOperationsController::class, 'workspace'])->name('evidence.index');

        Route::get('/rules', [SocOperationsController::class, 'rulesIndex'])->name('rules.index');
        Route::post('/rules', [SocOperationsController::class, 'storeRule'])->name('rules.store');
        Route::post('/rules/{rule}/evaluate', [SocOperationsController::class, 'evaluateRule'])->name('rules.evaluate');

        Route::get('/playbooks', [SocOperationsController::class, 'playbooksAndMitre'])->name('playbooks.index');
        Route::get('/mitre', [SocOperationsController::class, 'playbooksAndMitre'])->name('mitre.index');
        Route::get('/scenarios', [SocOperationsController::class, 'playbooksAndMitre'])->name('scenarios.index');
        Route::post('/scenarios/{scenario}/start', [SocOperationsController::class, 'startScenario'])->name('scenarios.start');
        Route::post('/cyberchef/run', [SocOperationsController::class, 'runCyberChef'])->middleware('throttle:120,1')->name('cyberchef.run');

        Route::post('/alerts/{alert}/triage', [SocIncidentAndAssessmentController::class, 'triageAlert'])->name('alerts.triage');
        Route::post('/sessions/{session}/incidents', [SocIncidentAndAssessmentController::class, 'storeIncident'])->name('incidents.store');
        Route::post('/incidents/{incident}/transition', [SocIncidentAndAssessmentController::class, 'transitionIncident'])->name('incidents.transition');
        Route::post('/incidents/{incident}/correlate', [SocIncidentAndAssessmentController::class, 'correlateToIncident'])->name('incidents.correlate');
        Route::post('/incidents/{incident}/notes', [SocIncidentAndAssessmentController::class, 'addIncidentNote'])->name('incidents.notes.store');
        Route::post('/sessions/{session}/evidence', [SocIncidentAndAssessmentController::class, 'captureEvidence'])->name('evidence.store');
        Route::post('/sessions/{session}/assess', [SocIncidentAndAssessmentController::class, 'submitForAssessment'])->name('sessions.assess');

        Route::get('/reports', [SocIncidentAndAssessmentController::class, 'reportsIndex'])->name('reports.index');
        Route::get('/reports/{assessment}/pdf', [SocIncidentAndAssessmentController::class, 'exportAnalystReportPdf'])->name('reports.pdf');
    });

    // Cybersecurity Challenges & Capture the Flag (CTF) — Authenticated Trainee & Staff Routes
    Route::prefix('challenges')->name('ctf.')->group(function () {
        Route::get('/', [CtfChallengeController::class, 'index'])->name('index');
        Route::get('/challenges/{challenge}/files/{fileKey}', [CtfChallengeController::class, 'downloadApprovedFile'])->name('files.download');
        Route::post('/challenges/{challenge}/hints/unlock', [CtfChallengeController::class, 'unlockHint'])->name('hints.unlock');
        Route::post('/challenges/{challenge}/submit', [CtfChallengeController::class, 'submitFlag'])->middleware('throttle:60,1')->name('submit');
        Route::get('/competitions', [CtfChallengeController::class, 'competitionsAndTeams'])->name('competitions.index');
        Route::post('/profile', [CtfChallengeController::class, 'updateProfile'])->name('profile.update');
        Route::post('/events/{event}/teams', [CtfChallengeController::class, 'createTeam'])->name('teams.store');
        Route::post('/teams/{team}/join', [CtfChallengeController::class, 'joinTeam'])->name('teams.join');
        Route::get('/leaderboard', [CtfChallengeController::class, 'leaderboard'])->name('leaderboard.index');
    });

    // Digital Evidence Portfolio — Authenticated Trainee & Staff Routes
    Route::prefix('portfolio')->name('portfolio.')->group(function () {
        Route::get('/', [DigitalEvidencePortfolioController::class, 'index'])->name('index');
        Route::get('/collections', [DigitalEvidencePortfolioController::class, 'index'])->name('collections.index');
        Route::get('/export-center', [DigitalEvidencePortfolioController::class, 'index'])->name('export.view');
        Route::post('/evidence', [DigitalEvidencePortfolioController::class, 'storeEvidence'])->name('evidence.store');
        Route::post('/evidence/{record}/revise', [DigitalEvidencePortfolioController::class, 'reviseEvidence'])->name('evidence.revise');
        Route::get('/evidence/{record}/download', [DigitalEvidencePortfolioController::class, 'downloadEvidence'])->name('evidence.download');
        Route::post('/collections', [DigitalEvidencePortfolioController::class, 'storeCollection'])->name('collections.store');
        Route::post('/collections/{collection}/items', [DigitalEvidencePortfolioController::class, 'addToCollection'])->name('collections.items.store');
        Route::get('/export/{format}', [DigitalEvidencePortfolioController::class, 'exportPortfolio'])->name('export');
    });

    // Profile Management
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Instructor / Assessor & Administrator Assessment Review + Reporting
Route::middleware(['auth', 'role:super_admin,training_admin,instructor'])->group(function () {
    Route::get('/dashboard/invigilator', [DashboardController::class, 'index'])->name('dashboard.invigilator');
    Route::get('/dashboard/assessor', [DashboardController::class, 'index'])->name('dashboard.assessor');
    Route::get('/instructor/assessments', [InstructorController::class, 'index'])->name('instructor.assessments');
    Route::get('/instructor/sessions/{session}', [InstructorController::class, 'show'])->name('instructor.sessions.show');
    Route::post('/instructor/sessions/{session}/review', [InstructorController::class, 'submitReview'])->name('instructor.sessions.review');
    Route::put('/cyberchef/exercises/{exercise}/rubric', [CyberChefLabController::class, 'updateRubric'])->name('cyberchef.rubric.update');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
    Route::get('/reports/cohorts/{cohort}/broadsheet', [ReportController::class, 'broadsheet'])->name('reports.broadsheet');
    Route::get('/reports/cohorts/{cohort}/broadsheet/pdf', [ReportController::class, 'broadsheetPdf'])->name('reports.broadsheet.pdf');

    // Cybersecurity LMS — Instructor & Administrator Management Routes
    Route::prefix('lms/admin')->name('lms.')->group(function () {
        Route::get('/courses', [LmsCourseController::class, 'adminIndex'])->name('admin.courses');
        Route::post('/categories', [LmsCourseController::class, 'storeCategory'])->name('categories.store');
        Route::post('/courses', [LmsCourseController::class, 'storeCourse'])->name('courses.store');
        Route::put('/courses/{course}', [LmsCourseController::class, 'updateCourse'])->name('courses.update');
        Route::post('/courses/{course}/duplicate', [LmsCourseController::class, 'duplicateCourse'])->name('courses.duplicate');
        Route::post('/courses/{course}/enrol', [LmsCourseController::class, 'enrolTrainee'])->name('courses.enrol');
        Route::post('/courses/{course}/modules', [LmsCourseController::class, 'storeModule'])->name('modules.store');
        Route::post('/courses/{course}/modules/reorder', [LmsCourseController::class, 'reorderModules'])->name('modules.reorder');
        Route::get('/courses/{course}/lessons/builder/{lesson?}', [LmsCourseController::class, 'editLesson'])->name('lessons.edit');
        Route::post('/courses/{course}/lessons', [LmsCourseController::class, 'saveLesson'])->name('lessons.save');
        Route::post('/modules/{module}/lessons/reorder', [LmsCourseController::class, 'reorderLessons'])->name('lessons.reorder');

        Route::post('/pathways', [LmsDashboardController::class, 'storePathway'])->name('pathways.store');
        Route::post('/pathways/{pathway}/items', [LmsDashboardController::class, 'addPathwayItem'])->name('pathways.items.store');

        Route::post('/resources', [LmsEngagementController::class, 'storeResource'])->name('resources.store');
        Route::post('/assignments', [LmsAssessmentController::class, 'storeAssignment'])->name('assignments.store');
        Route::post('/assignments/submissions/{submission}/grade', [LmsAssessmentController::class, 'gradeSubmission'])->name('assignments.submissions.grade');
        Route::post('/quizzes', [LmsAssessmentController::class, 'storeQuiz'])->name('quizzes.store');
        Route::post('/courses/{course}/gradebook-weights', [LmsAssessmentController::class, 'updateGradebookWeights'])->name('gradebook.weights');

        Route::post('/competencies', [LmsAssessmentController::class, 'storeCompetency'])->name('competencies.store');
        Route::post('/competencies/{competency}/assess', [LmsAssessmentController::class, 'assessCompetency'])->name('competencies.assess');

        Route::post('/attendance/sessions', [LmsEngagementController::class, 'storeTrainingSession'])->name('attendance.sessions.store');
        Route::post('/attendance/sessions/{session}/mark', [LmsEngagementController::class, 'markAttendance'])->name('attendance.mark');

        Route::post('/certificates/issue', [LmsEngagementController::class, 'issueCertificate'])->name('certificates.issue');
        Route::post('/certificates/{certificate}/revoke', [LmsEngagementController::class, 'revokeCertificate'])->name('certificates.revoke');
        Route::post('/certificates/{certificate}/replace', [LmsEngagementController::class, 'replaceCertificate'])->name('certificates.replace');
    });

    // Examination Centre — Instructor, Invigilator & Administrator Routes
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::get('/questions', [ExamQuestionBankController::class, 'index'])->name('questions.index');
        Route::get('/categories', [ExamQuestionBankController::class, 'index'])->name('categories.index');
        Route::post('/categories', [ExamQuestionBankController::class, 'storeCategory'])->name('categories.store');
        Route::post('/questions', [ExamQuestionBankController::class, 'storeQuestion'])->name('questions.store');
        Route::put('/questions/{question}/status', [ExamQuestionBankController::class, 'updateQuestionStatus'])->name('questions.status');
        Route::post('/questions/import/preview', [ExamQuestionBankController::class, 'previewCsvImport'])->name('questions.import.preview');
        Route::post('/questions/import/commit', [ExamQuestionBankController::class, 'commitCsvImport'])->name('questions.import.commit');
        Route::get('/questions/export/csv', [ExamQuestionBankController::class, 'exportCsv'])->name('questions.export.csv');

        Route::get('/builder', [ExamBuilderController::class, 'index'])->name('builder');
        Route::get('/registrations', [ExamBuilderController::class, 'index'])->name('registrations');
        Route::get('/groups', [ExamBuilderController::class, 'index'])->name('groups');
        Route::get('/settings', [ExamBuilderController::class, 'index'])->name('settings');
        Route::post('/blueprints', [ExamBuilderController::class, 'storeBlueprint'])->name('blueprints.store');
        Route::post('/examinations', [ExamBuilderController::class, 'storeExamination'])->name('examinations.store');
        Route::post('/examinations/{examination}/sections', [ExamBuilderController::class, 'storeSection'])->name('sections.store');
        Route::post('/examinations/{examination}/publish', [ExamBuilderController::class, 'publishExamination'])->name('examinations.publish');
        Route::post('/groups', [ExamBuilderController::class, 'storeGroup'])->name('groups.store');
        Route::post('/examinations/{examination}/register', [ExamBuilderController::class, 'registerCandidates'])->name('examinations.register');
        Route::post('/examinations/{examination}/accommodations', [ExamBuilderController::class, 'storeAccommodation'])->name('accommodations.store');
        Route::post('/settings', [ExamBuilderController::class, 'updateSettings'])->name('settings.update');

        Route::get('/monitor', [ExamMonitorAndReportingController::class, 'liveMonitor'])->name('monitor');
        Route::post('/examinations/{examination}/incidents', [ExamMonitorAndReportingController::class, 'recordIncident'])->name('incidents.store');

        Route::get('/grading', [ExamMonitorAndReportingController::class, 'gradingAndModeration'])->name('grading');
        Route::get('/moderation', [ExamMonitorAndReportingController::class, 'gradingAndModeration'])->name('moderation');
        Route::post('/responses/{response}/grade', [ExamMonitorAndReportingController::class, 'gradeResponse'])->name('responses.grade');
        Route::post('/attempts/{attempt}/moderate', [ExamMonitorAndReportingController::class, 'moderateAttempt'])->name('attempts.moderate');
        Route::post('/examinations/{examination}/release-results', [ExamMonitorAndReportingController::class, 'releaseResults'])->name('results.release');

        Route::get('/broadsheets', [ExamMonitorAndReportingController::class, 'resultsAndBroadsheets'])->name('broadsheets');
        Route::get('/analysis', [ExamMonitorAndReportingController::class, 'resultsAndBroadsheets'])->name('analysis');
        Route::get('/audit-logs', [ExamMonitorAndReportingController::class, 'resultsAndBroadsheets'])->name('audit-logs');
        Route::get('/examinations/{examination}/broadsheet/export/{format}', [ExamMonitorAndReportingController::class, 'exportBroadsheet'])->name('broadsheet.export');
    });

    // Virtual SOC — Instructor & Administrator Management Routes
    Route::prefix('soc')->name('soc.')->group(function () {
        Route::put('/organization', [SocOperationsController::class, 'updateOrganization'])->name('organization.update');
        Route::post('/playbooks', [SocOperationsController::class, 'storePlaybook'])->name('playbooks.store');
        Route::post('/scenarios/{scenario}/escalation', [SocOperationsController::class, 'updateScenarioEscalation'])->name('scenarios.escalation');
        Route::post('/threat-intel', [SocOperationsController::class, 'storeThreatIndicator'])->name('threat-intel.store');
        Route::post('/assessments/{assessment}/feedback', [SocIncidentAndAssessmentController::class, 'saveInstructorFeedback'])->name('assessments.feedback');
    });

    // Cybersecurity Challenges & CTF — Instructor & Administrator Management Routes
    Route::prefix('challenges/admin')->name('ctf.')->group(function () {
        Route::get('/', [CtfChallengeController::class, 'adminIndex'])->name('admin.index');
        Route::post('/events', [CtfChallengeController::class, 'storeEvent'])->name('events.store');
        Route::post('/challenges', [CtfChallengeController::class, 'storeChallenge'])->name('challenges.store');
        Route::post('/solves/{solve}/feedback', [CtfChallengeController::class, 'saveSolveFeedback'])->name('solves.feedback');
        Route::post('/leaderboard-visibility', [CtfChallengeController::class, 'togglePublicLeaderboard'])->name('leaderboard.toggle');
    });

    // Digital Evidence Portfolio — Instructor & Administrator Review Routes
    Route::prefix('portfolio')->name('portfolio.')->group(function () {
        Route::get('/review', [DigitalEvidencePortfolioController::class, 'index'])->name('review.index');
        Route::post('/evidence/{record}/review', [DigitalEvidencePortfolioController::class, 'reviewEvidence'])->name('evidence.review');
    });

    // CyberChef Laboratory — Instructor & Administrator Management Routes
    Route::prefix('cyberchef/manage')->name('cyberchef.manage.')->group(function () {
        Route::get('/', [CyberChefLaboratoryController::class, 'instructorManagement'])->name('index');
        Route::post('/exercises', [CyberChefLaboratoryController::class, 'storeExercise'])->name('exercises.store');
        Route::post('/exercises/{exercise}/lifecycle', [CyberChefLaboratoryController::class, 'updateExerciseLifecycle'])->name('exercises.lifecycle');
        Route::post('/exercises/{exercise}/preview', [CyberChefLaboratoryController::class, 'previewAsTrainee'])->name('exercises.preview');
        Route::post('/policies', [CyberChefLaboratoryController::class, 'storeOperationPolicy'])->name('policies.store');
        Route::post('/templates', [CyberChefLaboratoryController::class, 'storeRecipeTemplate'])->name('templates.store');
        Route::post('/datasets', [CyberChefLaboratoryController::class, 'storeDataset'])->name('datasets.store');
        Route::post('/assignments', [CyberChefLaboratoryController::class, 'storeAssignment'])->name('assignments.store');
    });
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
    Route::put('/courses/{course}', [AdminController::class, 'updateCourse'])->name('courses.update');
    Route::post('/cohorts', [AdminController::class, 'storeCohort'])->name('cohorts.store');
    Route::put('/cohorts/{cohort}', [AdminController::class, 'updateCohort'])->name('cohorts.update');
    Route::post('/cohorts/{cohort}/enrol', [AdminController::class, 'enrolTrainee'])->name('cohorts.enrol');
    Route::post('/cohorts/{cohort}/assign-lab', [AdminController::class, 'assignLabToCohort'])->name('cohorts.assign-lab');
    Route::put('/laboratories/{laboratory}', [AdminController::class, 'updateLaboratory'])->name('laboratories.update');

    Route::get('/settings', [AdminController::class, 'settings'])->name('settings.index');
    Route::post('/settings', [AdminController::class, 'updateSettings'])->name('settings.update');
});

require __DIR__.'/auth.php';
