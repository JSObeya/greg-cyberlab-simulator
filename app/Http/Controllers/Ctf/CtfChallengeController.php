<?php

namespace App\Http\Controllers\Ctf;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Ctf\CtfChallenge;
use App\Models\Ctf\CtfEvent;
use App\Models\Ctf\CtfHintUnlock;
use App\Models\Ctf\CtfProfile;
use App\Models\Ctf\CtfSolve;
use App\Models\Ctf\CtfTeam;
use App\Models\Ctf\CtfTeamMember;
use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\Ctf\CtfChallengeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class CtfChallengeController extends Controller
{
    public function __construct(public CtfChallengeService $ctfService) {}

    public function index(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;
        $category = trim((string) $request->input('category', ''));
        $difficulty = trim((string) $request->input('difficulty', ''));
        $eventId = $request->integer('event_id') ?: null;

        $challengesQuery = CtfChallenge::with(['event:id,event_code,title,mode', 'competency:id,code,title'])
            ->withCount('solves')
            ->when($user->isTrainee(), fn ($q) => $q->where('is_published', true))
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($difficulty !== '', fn ($q) => $q->where('difficulty', $difficulty))
            ->when($eventId, fn ($q) => $q->where('ctf_event_id', $eventId))
            ->orderBy('sort_order')
            ->orderBy('id');

        $challenges = $challengesQuery->get();

        $solvesByChallenge = $trainee
            ? CtfSolve::where('trainee_id', $trainee->id)->get()->keyBy('ctf_challenge_id')
            : collect();

        $unlocksByChallenge = $trainee
            ? CtfHintUnlock::where('trainee_id', $trainee->id)->get()->groupBy('ctf_challenge_id')
            : collect();

        $sanitized = $challenges->map(function (CtfChallenge $c) use ($solvesByChallenge, $unlocksByChallenge): array {
            $unlockedKeys = ($unlocksByChallenge->get($c->id) ?? collect())->pluck('hint_key')->all();

            return $this->ctfService->serializeChallengeForTrainee(
                $c,
                $unlockedKeys,
                $solvesByChallenge->get($c->id),
                (int) $c->solves_count
            );
        })->values();

        $myTotalPoints = $trainee ? (int) CtfSolve::where('trainee_id', $trainee->id)->sum('awarded_points') : 0;
        $mySolvedCount = $trainee ? $solvesByChallenge->count() : 0;
        $profile = $trainee ? CtfProfile::where('trainee_id', $trainee->id)->first() : null;

        return Inertia::render('Ctf/Catalogue', [
            'challenges' => $sanitized,
            'categories' => CtfChallenge::CATEGORIES,
            'events' => CtfEvent::where('is_published', true)->orderByDesc('id')->get(['id', 'event_code', 'title', 'mode']),
            'filters' => ['category' => $category, 'difficulty' => $difficulty, 'event_id' => $eventId ?: ''],
            'progress' => [
                'solved_count' => $mySolvedCount,
                'total_challenges' => CtfChallenge::where('is_published', true)->count(),
                'practice_ctf_points' => $myTotalPoints,
                'score_classification' => 'practice_ctf_points',
            ],
            'profile' => $profile,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function unlockHint(Request $request, CtfChallenge $challenge): JsonResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return response()->json(['error' => 'Only trainee accounts can unlock challenge hints.'], 422);
        }

        $validated = $request->validate(['hint_key' => ['required', 'string', 'max:40']]);

        try {
            $hint = $this->ctfService->unlockHint($challenge, $trainee, $validated['hint_key']);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json(['unlocked' => true, 'hint' => $hint]);
    }

    public function submitFlag(Request $request, CtfChallenge $challenge): JsonResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return response()->json(['error' => 'Only trainee accounts can submit challenge flags.'], 422);
        }

        $validated = $request->validate([
            'flag' => ['required', 'string', 'max:300'],
        ]);

        $res = $this->ctfService->submitFlag($challenge, $trainee, $validated['flag'], $request->ip());

        return response()->json($res, $res['http_status']);
    }

    public function downloadApprovedFile(Request $request, CtfChallenge $challenge, string $fileKey): HttpResponse
    {
        if ($request->user()->isTrainee() && ! $challenge->is_published) {
            abort(403, 'Challenge is not published.');
        }

        $file = collect($challenge->approved_files_json ?? [])->firstWhere('key', $fileKey);
        if (! $file) {
            abort(404, 'Approved training file not found.');
        }

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($file['filename'] ?? 'artifact.txt'));

        return response((string) ($file['content'] ?? ''), 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function competitionsAndTeams(Request $request): Response
    {
        $user = $request->user();
        $trainee = $user->trainee;

        $events = CtfEvent::with(['cohort:id,code,name', 'teams.members.trainee.user:id,name'])
            ->withCount('challenges')
            ->orderByDesc('id')
            ->get();

        $myTeamIds = $trainee
            ? CtfTeamMember::where('trainee_id', $trainee->id)->pluck('ctf_team_id')->all()
            : [];

        $profile = $trainee ? CtfProfile::where('trainee_id', $trainee->id)->first() : null;

        return Inertia::render('Ctf/CompetitionsAndTeams', [
            'events' => $events,
            'myTeamIds' => $myTeamIds,
            'profile' => $profile,
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return back()->with('error', 'Only trainees have CTF display alias profiles.');
        }

        $validated = $request->validate([
            'display_alias' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_\- ]+$/'],
            'show_alias_only' => ['boolean'],
        ]);

        CtfProfile::updateOrCreate(
            ['trainee_id' => $trainee->id],
            [
                'display_alias' => trim($validated['display_alias']),
                'show_alias_only' => (bool) ($validated['show_alias_only'] ?? true),
            ]
        );

        return back()->with('success', 'CTF display alias updated.');
    }

    public function createTeam(Request $request, CtfEvent $event): RedirectResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return back()->with('error', 'Only trainees can form competition teams.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
        ]);

        $cohortId = $trainee->enrolments()->latest('id')->value('cohort_id');
        $team = CtfTeam::create([
            'ctf_event_id' => $event->id,
            'cohort_id' => $cohortId,
            'team_code' => 'TEAM-'.strtoupper(Str::random(6)),
            'name' => strip_tags($validated['name']),
            'captain_trainee_id' => $trainee->id,
        ]);

        CtfTeamMember::create([
            'ctf_team_id' => $team->id,
            'trainee_id' => $trainee->id,
            'joined_at' => now(),
        ]);

        return back()->with('success', "Competition team '{$team->name}' ({$team->team_code}) created.");
    }

    public function joinTeam(Request $request, CtfTeam $team): RedirectResponse
    {
        $trainee = $request->user()->trainee;
        if (! $trainee) {
            return back()->with('error', 'Only trainees can join competition teams.');
        }

        CtfTeamMember::firstOrCreate(
            ['ctf_team_id' => $team->id, 'trainee_id' => $trainee->id],
            ['joined_at' => now()]
        );

        return back()->with('success', "Joined team '{$team->name}'.");
    }

    public function leaderboard(Request $request): Response
    {
        $user = $request->user();
        $cohortId = $request->integer('cohort_id') ?: null;
        $eventId = $request->integer('event_id') ?: null;
        $publicEnabled = SystemSetting::getValue('ctf_public_leaderboard_enabled', '1') === '1';

        if ($eventId) {
            $ev = CtfEvent::find($eventId);
            if ($ev && ! $ev->show_public_leaderboard) {
                $publicEnabled = false;
            }
        }

        $canViewRankings = $publicEnabled || ! $user->isTrainee();
        $board = $canViewRankings
            ? $this->ctfService->buildLeaderboard($cohortId, $eventId, ! $user->isTrainee())
            : ['score_classification' => 'practice_ctf_points', 'notice' => 'Public rankings have been disabled by administration.', 'individual' => [], 'teams' => []];

        return Inertia::render('Ctf/Leaderboard', [
            'publicLeaderboardEnabled' => $publicEnabled,
            'canViewRankings' => $canViewRankings,
            'leaderboard' => $board,
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'events' => CtfEvent::orderByDesc('id')->get(['id', 'event_code', 'title']),
            'filters' => ['cohort_id' => $cohortId ?: '', 'event_id' => $eventId ?: ''],
            'canManage' => ! $user->isTrainee(),
        ]);
    }

    public function adminIndex(Request $request): Response
    {
        $challenges = CtfChallenge::with(['event:id,event_code,title', 'competency:id,code,title'])
            ->withCount('solves')
            ->latest()
            ->get();

        $solves = CtfSolve::with(['challenge:id,challenge_code,title', 'trainee.user:id,name', 'team:id,name'])
            ->latest('solved_at')
            ->limit(60)
            ->get();

        return Inertia::render('Ctf/Admin', [
            'challenges' => $challenges,
            'events' => CtfEvent::with('cohort:id,code,name')->latest()->get(),
            'solves' => $solves,
            'categories' => CtfChallenge::CATEGORIES,
            'competencies' => LmsCompetency::orderBy('code')->get(['id', 'code', 'title']),
            'laboratories' => Laboratory::where('is_published', true)->orderBy('sort_order')->get(['id', 'lab_code', 'title', 'lab_type']),
            'cohorts' => Cohort::orderBy('name')->get(['id', 'code', 'name']),
            'publicLeaderboardEnabled' => SystemSetting::getValue('ctf_public_leaderboard_enabled', '1') === '1',
        ]);
    }

    public function storeEvent(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_code' => ['required', 'string', 'max:40', 'unique:ctf_events,event_code'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'mode' => ['required', 'in:individual,team,hybrid'],
            'cohort_id' => ['nullable', 'exists:cohorts,id'],
            'show_public_leaderboard' => ['boolean'],
        ]);

        CtfEvent::create([
            ...$validated,
            'event_code' => strtoupper($validated['event_code']),
            'show_public_leaderboard' => (bool) ($validated['show_public_leaderboard'] ?? true),
            'is_published' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'CTF competition event created.');
    }

    public function storeChallenge(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ctf_event_id' => ['nullable', 'exists:ctf_events,id'],
            'title' => ['required', 'string', 'max:220'],
            'description' => ['required', 'string'],
            'category' => ['required', 'in:'.implode(',', array_keys(CtfChallenge::CATEGORIES))],
            'difficulty' => ['required', 'in:Foundation,Intermediate,Advanced'],
            'fictional_scenario' => ['required', 'string'],
            'expected_flag' => ['required', 'string', 'min:4', 'max:255'],
            'case_sensitive' => ['boolean'],
            'max_points' => ['required', 'integer', 'min:10', 'max:1000'],
            'rate_limit_per_minute' => ['required', 'integer', 'min:1', 'max:30'],
            'time_limit_minutes' => ['nullable', 'integer', 'min:5', 'max:480'],
            'learning_objective' => ['nullable', 'string', 'max:500'],
            'competency_id' => ['nullable', 'exists:lms_competencies,id'],
            'laboratory_id' => ['nullable', 'exists:laboratories,id'],
            'workspace_type' => ['required', 'in:cyberchef,simulator,soc,standalone'],
            'required_tools' => ['nullable', 'array'],
            'hints' => ['nullable', 'array'],
            'approved_files' => ['nullable', 'array'],
        ]);

        $caseSensitive = (bool) ($validated['case_sensitive'] ?? false);

        $challenge = CtfChallenge::create([
            'ctf_event_id' => $validated['ctf_event_id'] ?? null,
            'challenge_code' => 'CTF-'.strtoupper(Str::random(6)),
            'title' => strip_tags($validated['title']),
            'description' => strip_tags($validated['description']),
            'category' => $validated['category'],
            'difficulty' => $validated['difficulty'],
            'fictional_scenario' => strip_tags($validated['fictional_scenario']),
            'approved_files_json' => $validated['approved_files'] ?? [],
            'required_tools_json' => $validated['required_tools'] ?? ['CyberChef'],
            'hints_json' => $validated['hints'] ?? [],
            'max_points' => (int) $validated['max_points'],
            'flag_hash' => $this->ctfService->hashFlag($validated['expected_flag'], $caseSensitive),
            'flag_encrypted' => $this->ctfService->encryptFlag($validated['expected_flag']),
            'case_sensitive' => $caseSensitive,
            'rate_limit_per_minute' => (int) $validated['rate_limit_per_minute'],
            'time_limit_minutes' => $validated['time_limit_minutes'] ?? null,
            'learning_objective' => $validated['learning_objective'] ?? null,
            'competency_id' => $validated['competency_id'] ?? null,
            'laboratory_id' => $validated['laboratory_id'] ?? null,
            'workspace_type' => $validated['workspace_type'],
            'is_published' => true,
            'sort_order' => CtfChallenge::count() + 1,
            'created_by' => $request->user()->id,
        ]);

        AuditService::record('ctf.challenge.created', 'CtfChallenge', $challenge->id, [
            'challenge_code' => $challenge->challenge_code,
            'category' => $challenge->category,
        ], $request->user()->id);

        return back()->with('success', "Challenge {$challenge->challenge_code} created with securely hashed flag storage.");
    }

    public function saveSolveFeedback(Request $request, CtfSolve $solve): RedirectResponse
    {
        $validated = $request->validate([
            'instructor_feedback' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $solve->update([
            'instructor_feedback' => $validated['instructor_feedback'],
            'feedback_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Instructor feedback attached to trainee challenge solve.');
    }

    public function togglePublicLeaderboard(Request $request): RedirectResponse
    {
        $enabled = $request->boolean('enabled');
        SystemSetting::setValue('ctf_public_leaderboard_enabled', $enabled ? '1' : '0');

        AuditService::record('ctf.leaderboard.visibility_changed', 'SystemSetting', null, [
            'ctf_public_leaderboard_enabled' => $enabled,
        ], $request->user()->id);

        return back()->with('success', $enabled ? 'Public CTF leaderboard enabled.' : 'Public CTF leaderboard disabled by administration.');
    }
}
