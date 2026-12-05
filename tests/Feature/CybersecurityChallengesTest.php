<?php

namespace Tests\Feature;

use App\Models\Cohort;
use App\Models\Ctf\CtfChallenge;
use App\Models\Ctf\CtfEvent;
use App\Models\Ctf\CtfSolve;
use App\Models\Ctf\CtfTeam;
use App\Models\Enrolment;
use App\Models\Role;
use App\Models\Trainee;
use App\Models\User;
use Database\Seeders\CtfChallengesSeeder;
use Database\Seeders\RoleAndUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CybersecurityChallengesTest extends TestCase
{
    use RefreshDatabase;

    private User $instructor;

    private User $trainee1;

    private User $trainee2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([
            RoleAndUserSeeder::class,
            CtfChallengesSeeder::class,
        ]);

        $this->instructor = User::whereHas('role', fn ($q) => $q->where('slug', 'instructor'))->firstOrFail();
        $this->trainee1 = User::whereHas('role', fn ($q) => $q->where('slug', 'trainee'))->firstOrFail();

        $traineeRole = Role::where('slug', 'trainee')->firstOrFail();
        $this->trainee2 = User::create([
            'name' => 'Second CTF Trainee',
            'email' => 'ctf2@gregicthub.test',
            'password' => bcrypt('Password123!'),
            'role_id' => $traineeRole->id,
            'status' => 'active',
        ]);
        $t2 = Trainee::create([
            'user_id' => $this->trainee2->id,
            'trainee_code' => 'TRN-CTF-002',
            'organization' => 'Greg & Co. ICT Hub',
            'rank_or_title' => 'Analyst',
        ]);

        $cohort = Cohort::first();
        if ($cohort) {
            Enrolment::firstOrCreate(['cohort_id' => $cohort->id, 'trainee_id' => $t2->id], ['enrolled_at' => now(), 'status' => 'active']);
        }
    }

    public function test_all_10_challenge_categories_seeded_and_flags_and_locked_hints_never_leak_to_trainees(): void
    {
        $seededCategories = CtfChallenge::pluck('category')->unique()->all();
        foreach (array_keys(CtfChallenge::CATEGORIES) as $requiredCategory) {
            $this->assertContains($requiredCategory, $seededCategories);
        }

        $resp = $this->actingAs($this->trainee1)->get(route('ctf.index'))->assertOk();
        $body = $resp->getContent();

        // Raw flags, flag_hash, flag_encrypted, and locked hint text MUST NEVER leak to trainee responses
        $this->assertStringNotContainsString('GREG{ROT13_IS_NOT_ENCRYPTION}', $body);
        $this->assertStringNotContainsString('GREG{CHAINED_CHEF_2026}', $body);
        $this->assertStringNotContainsString('flag_hash', $body);
        $this->assertStringNotContainsString('flag_encrypted', $body);
        $this->assertStringNotContainsString('Use the ROT13 operation in the offline CyberChef workspace.', $body);

        // Harmless approved file download works cleanly
        $ctf01 = CtfChallenge::where('challenge_code', 'CTF-01')->firstOrFail();
        $dl = $this->actingAs($this->trainee1)
            ->get(route('ctf.files.download', [$ctf01, 'note']))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('TERT{EBG13_VF_ABG_RAPELCGVBA}', $dl->getContent());
    }

    public function test_server_flag_validation_hint_penalties_duplicate_prevention_and_rate_limiting(): void
    {
        $ctf01 = CtfChallenge::where('challenge_code', 'CTF-01')->firstOrFail();
        $ctf01->update(['rate_limit_per_minute' => 2]);

        // Two wrong attempts hit the rate limit on the 3rd attempt (429)
        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.submit', $ctf01), ['flag' => 'GREG{WRONG_1}'])
            ->assertOk()
            ->assertJson(['correct' => false, 'points_awarded' => 0]);

        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.submit', $ctf01), ['flag' => 'GREG{WRONG_2}'])
            ->assertOk()
            ->assertJson(['correct' => false, 'points_awarded' => 0]);

        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.submit', $ctf01), ['flag' => 'GREG{ROT13_IS_NOT_ENCRYPTION}'])
            ->assertStatus(429)
            ->assertJson(['status' => 'rate_limited', 'correct' => false]);

        // Raise rate limit to verify hint penalty + correct flag + duplicate prevention
        $ctf01->update(['rate_limit_per_minute' => 10]);

        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.hints.unlock', $ctf01), ['hint_key' => 'H1'])
            ->assertOk()
            ->assertJsonPath('hint.penalty', 15);

        // Submit correct flag (case-insensitive) -> 100 - 15 = 85 points
        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.submit', $ctf01), ['flag' => 'greg{rot13_is_not_encryption}'])
            ->assertOk()
            ->assertJson([
                'status' => 'solved',
                'correct' => true,
                'points_awarded' => 85,
                'hint_penalty' => 15,
            ]);

        // Duplicate submission MUST NOT award duplicate points
        $this->actingAs($this->trainee1)
            ->postJson(route('ctf.submit', $ctf01), ['flag' => 'GREG{ROT13_IS_NOT_ENCRYPTION}'])
            ->assertOk()
            ->assertJson([
                'status' => 'already_solved',
                'points_awarded' => 0,
            ]);

        $this->assertSame(1, CtfSolve::where('ctf_challenge_id', $ctf01->id)->where('trainee_id', $this->trainee1->trainee->id)->count());
    }

    public function test_rbac_access_control_on_admin_endpoints_and_instructor_challenge_creation(): void
    {
        // Trainees blocked from admin CTF routes (403)
        $this->actingAs($this->trainee1)->get(route('ctf.admin.index'))->assertForbidden();
        $this->actingAs($this->trainee1)->post(route('ctf.challenges.store'), ['title' => 'Unauthorized'])->assertForbidden();
        $this->actingAs($this->trainee1)->post(route('ctf.leaderboard.toggle'), ['enabled' => false])->assertForbidden();

        // Instructor creates a new controlled challenge cleanly
        $this->actingAs($this->instructor)->post(route('ctf.challenges.store'), [
            'title' => 'Custom Defensive Log Verification',
            'description' => 'Verify benign vs unauthorized entries in synthetic log.',
            'category' => 'log_investigation',
            'difficulty' => 'Intermediate',
            'fictional_scenario' => 'Synthetic firewall log review in RFC 5737 range.',
            'expected_flag' => 'GREG{CUSTOM_SAFE_FLAG_99}',
            'max_points' => 120,
            'rate_limit_per_minute' => 5,
            'workspace_type' => 'soc',
        ])->assertRedirect();

        $created = CtfChallenge::where('title', 'Custom Defensive Log Verification')->firstOrFail();
        $this->assertArrayNotHasKey('flag_hash', $created->toArray());
        $this->assertArrayNotHasKey('flag_encrypted', $created->toArray());
    }

    public function test_team_deduplication_aliases_cohort_leaderboard_accuracy_and_admin_disable_toggle(): void
    {
        $teamEvent = CtfEvent::where('event_code', 'CTF-COHORT-2026')->firstOrFail();
        $ctf02 = CtfChallenge::where('challenge_code', 'CTF-02')->firstOrFail(); // 100 pts
        $ctf04 = CtfChallenge::where('challenge_code', 'CTF-04')->firstOrFail(); // 150 pts

        // Configure trainee display aliases
        $this->actingAs($this->trainee1)->post(route('ctf.profile.update'), ['display_alias' => 'CyberHawk_01', 'show_alias_only' => true])->assertRedirect();
        $this->actingAs($this->trainee2)->post(route('ctf.profile.update'), ['display_alias' => 'BlueShield_02', 'show_alias_only' => true])->assertRedirect();

        // Trainee 1 creates team; Trainee 2 joins same team
        $this->actingAs($this->trainee1)->post(route('ctf.teams.store', $teamEvent), ['name' => 'Alpha Defenders'])->assertRedirect();
        $team = CtfTeam::where('name', 'Alpha Defenders')->firstOrFail();
        $this->actingAs($this->trainee2)->post(route('ctf.teams.join', $team))->assertRedirect();

        // Both teammates solve CTF-02 (100 pts), and Trainee 2 also solves CTF-04 (150 pts -> 250 total)
        $this->actingAs($this->trainee1)->postJson(route('ctf.submit', $ctf02), ['flag' => 'GREG{CHAINED_CHEF_2026}'])->assertOk();
        $this->actingAs($this->trainee2)->postJson(route('ctf.submit', $ctf02), ['flag' => 'GREG{CHAINED_CHEF_2026}'])->assertOk();
        $this->actingAs($this->trainee2)->postJson(route('ctf.submit', $ctf04), ['flag' => 'GREG{MAGIC_BYTES_VERIFIED}'])->assertOk();

        // Check public leaderboard accuracy & alias privacy & team deduplication (100 + 150 = 250, NOT 350!)
        $boardPage = $this->actingAs($this->trainee1)->get(route('ctf.leaderboard.index'))->assertOk();
        $boardPage->assertInertia(fn ($page) => $page
            ->component('Ctf/Leaderboard')
            ->where('canViewRankings', true)
            ->where('leaderboard.score_classification', 'practice_ctf_points')
            ->where('leaderboard.individual.0.display_name', 'BlueShield_02')
            ->where('leaderboard.individual.0.total_points', 250)
            ->where('leaderboard.individual.1.display_name', 'CyberHawk_01')
            ->where('leaderboard.individual.1.total_points', 100)
            ->where('leaderboard.teams.0.team_name', 'Alpha Defenders')
            ->where('leaderboard.teams.0.total_points', 250)
        );

        // Instructor attaches feedback on Trainee 1's solve
        $solve1 = CtfSolve::where('trainee_id', $this->trainee1->trainee->id)->firstOrFail();
        $this->actingAs($this->instructor)->post(route('ctf.solves.feedback', $solve1), [
            'instructor_feedback' => 'Clean two-stage Base64 -> Hex decoding workflow.',
        ])->assertRedirect();
        $this->assertStringContainsString('Clean two-stage', $solve1->fresh()->instructor_feedback);

        // Admin/Instructor disables public rankings -> trainees see hidden empty board, staff still see rankings
        $this->actingAs($this->instructor)->post(route('ctf.leaderboard.toggle'), ['enabled' => false])->assertRedirect();

        $this->actingAs($this->trainee1)->get(route('ctf.leaderboard.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('canViewRankings', false)
            ->has('leaderboard.individual', 0)
        );

        $this->actingAs($this->instructor)->get(route('ctf.leaderboard.index'))->assertOk()->assertInertia(fn ($page) => $page
            ->where('canViewRankings', true)
            ->has('leaderboard.individual', 2)
        );
    }
}
