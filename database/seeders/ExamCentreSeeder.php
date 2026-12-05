<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\ExamCentre\ExamAssignment;
use App\Models\ExamCentre\ExamBlueprint;
use App\Models\ExamCentre\ExamGroup;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamQuestionCategory;
use App\Models\ExamCentre\ExamQuestionOption;
use App\Models\ExamCentre\ExamQuestionVersion;
use App\Models\ExamCentre\ExamSection;
use App\Models\ExamCentre\ExamSectionQuestion;
use App\Models\Laboratory;
use App\Models\Lms\LmsCompetency;
use App\Models\Trainee;
use App\Models\User;
use App\Services\ExamCentre\ExamAttemptService;
use Illuminate\Database\Seeder;

class ExamCentreSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::whereHas('role', fn ($q) => $q->whereIn('slug', ['super_admin', 'training_admin']))->first()
            ?? User::first();
        if (! $admin) {
            return;
        }

        $course = Course::first();
        $cohort = Cohort::first();
        $competency = LmsCompetency::first();
        $practicalLab = Laboratory::where('lab_code', 'LAB-30')->first() ?? Laboratory::where('lab_type', 'simulator')->first();
        $cyberchefLab = Laboratory::where('lab_code', 'CC-02')->first() ?? Laboratory::where('lab_type', 'cyberchef')->first();

        $catNet = ExamQuestionCategory::firstOrCreate(
            ['slug' => 'network-security-exams'],
            ['name' => 'Network Security & Traffic Analysis', 'description' => 'TCP/IP, DNS, ARP, DHCP, Firewall & VPN examinations', 'sort_order' => 1]
        );
        $catApp = ExamQuestionCategory::firstOrCreate(
            ['slug' => 'appsec-iam-exams'],
            ['name' => 'Web AppSec, IAM & Systems Hardening', 'description' => 'OWASP defense, RBAC, PKI, Linux & AD security', 'sort_order' => 2]
        );
        $catSoc = ExamQuestionCategory::firstOrCreate(
            ['slug' => 'soc-dfir-cyberchef-exams'],
            ['name' => 'SOC Operations, DFIR & CyberChef', 'description' => 'Log analysis, MITRE ATT&CK, CyberChef transformations & GRC', 'sort_order' => 3]
        );

        $blueprint = ExamBlueprint::firstOrCreate(
            ['code' => 'BP-CYB-HYBRID-2026'],
            [
                'title' => 'Greg & Co. Hybrid Cybersecurity Practitioner Blueprint',
                'description' => '50% Theory CBT, 30% Practical Laboratory, 20% CyberChef Operations',
                'distribution_json' => [
                    ['domain' => 'Network & AppSec Theory', 'weight' => 50],
                    ['domain' => 'Isolated Practical Lab Assessment', 'weight' => 30],
                    ['domain' => 'CyberChef Data Transformation', 'weight' => 20],
                ],
                'total_marks' => 100,
                'created_by' => $admin->id,
            ]
        );

        $seedQuestions = [
            [
                'question_uid' => 'Q-EX-001',
                'category_id' => $catNet->id,
                'subject_name' => 'Network Security',
                'topic' => 'DNS & ARP Security',
                'question_type' => 'single_mcq',
                'difficulty' => 'Foundation',
                'question_text' => 'Which switch security feature validates DHCP offers against trusted ports to prevent rogue DHCP servers on a LAN?',
                'marks' => 10,
                'allow_option_shuffle' => true,
                'options' => [
                    ['text' => 'DHCP Snooping', 'correct' => true],
                    ['text' => 'Split Horizon DNS', 'correct' => false],
                    ['text' => 'ICMP Redirect Filtering', 'correct' => false],
                    ['text' => 'BGP Route Dampening', 'correct' => false],
                ],
                'answer_key_json' => [],
                'config_json' => [],
            ],
            [
                'question_uid' => 'Q-EX-002',
                'category_id' => $catApp->id,
                'subject_name' => 'Application Security',
                'topic' => 'SQLi & XSS Defense',
                'question_type' => 'multiple_response',
                'difficulty' => 'Intermediate',
                'question_text' => 'Select ALL defensive controls that directly mitigate SQL Injection and Cross-Site Scripting (XSS) in web applications.',
                'marks' => 10,
                'allow_option_shuffle' => true,
                'options' => [
                    ['text' => 'Parameterized queries (prepared statements)', 'correct' => true],
                    ['text' => 'Context-aware output encoding and strict CSP', 'correct' => true],
                    ['text' => 'Disabling HTTPS TLS certificates', 'correct' => false],
                    ['text' => 'Client-side-only JavaScript length checks', 'correct' => false],
                ],
                'answer_key_json' => [],
                'config_json' => [],
            ],
            [
                'question_uid' => 'Q-EX-003',
                'category_id' => $catNet->id,
                'subject_name' => 'Network Security',
                'topic' => 'Transport Security',
                'question_type' => 'true_false',
                'difficulty' => 'Foundation',
                'question_text' => 'Base64 encoding provides cryptographic confidentiality equivalent to AES-256 encryption.',
                'marks' => 5,
                'allow_option_shuffle' => false,
                'options' => [
                    ['text' => 'True', 'correct' => false],
                    ['text' => 'False', 'correct' => true],
                ],
                'answer_key_json' => ['correct' => 'False'],
                'config_json' => [],
            ],
            [
                'question_uid' => 'Q-EX-004',
                'category_id' => $catNet->id,
                'subject_name' => 'Network Security',
                'topic' => 'Standard Ports',
                'question_type' => 'numerical',
                'difficulty' => 'Foundation',
                'question_text' => 'What is the standard TCP port number used by HTTPS (HTTP over TLS)?',
                'marks' => 5,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => ['value' => 443, 'tolerance' => 0],
                'config_json' => [],
            ],
            [
                'question_uid' => 'Q-EX-005',
                'category_id' => $catSoc->id,
                'subject_name' => 'SOC Operations',
                'topic' => 'Incident Response Lifecycle',
                'question_type' => 'ordering',
                'difficulty' => 'Intermediate',
                'question_text' => 'Arrange the NIST Incident Response lifecycle phases in their standard operational sequence.',
                'marks' => 10,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => ['sequence' => ['Preparation', 'Detection & Analysis', 'Containment & Eradication', 'Post-Incident Activity']],
                'config_json' => ['items' => ['Post-Incident Activity', 'Preparation', 'Containment & Eradication', 'Detection & Analysis']],
            ],
            [
                'question_uid' => 'Q-EX-006',
                'category_id' => $catNet->id,
                'subject_name' => 'Email Security',
                'topic' => 'SPF, DKIM & DMARC',
                'question_type' => 'matching',
                'difficulty' => 'Intermediate',
                'question_text' => 'Match each email authentication control to its primary defensive function.',
                'marks' => 10,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => ['mapping' => [
                    'SPF' => 'Authorizes sending mail server IPs via DNS TXT',
                    'DKIM' => 'Cryptographically signs message headers and body',
                    'DMARC' => 'Enforces alignment policy and aggregate reporting',
                ]],
                'config_json' => [
                    'left_items' => ['SPF', 'DKIM', 'DMARC'],
                    'right_targets' => [
                        'Authorizes sending mail server IPs via DNS TXT',
                        'Cryptographically signs message headers and body',
                        'Enforces alignment policy and aggregate reporting',
                    ],
                ],
            ],
            [
                'question_uid' => 'Q-EX-007',
                'category_id' => $catNet->id,
                'subject_name' => 'Network Diagnostics',
                'topic' => 'DNS Investigation',
                'question_type' => 'simulated_terminal',
                'difficulty' => 'Intermediate',
                'question_text' => 'Write a safe dig command querying internal authoritative server 192.0.2.10 for the A record of intranet.example.',
                'marks' => 10,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => ['accepted' => ['dig @192.0.2.10 intranet.example A', 'dig @192.0.2.10 intranet.example']],
                'config_json' => [],
            ],
            [
                'question_uid' => 'Q-EX-008',
                'category_id' => $catApp->id,
                'subject_name' => 'Practical Defense',
                'topic' => 'Web Application Security',
                'question_type' => 'practical_lab',
                'difficulty' => 'Advanced',
                'question_text' => 'Complete the isolated Web Application Security practical lab assessment (hints disabled) and submit verified remediation evidence.',
                'marks' => 20,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => [],
                'config_json' => ['laboratory_id' => $practicalLab?->id],
            ],
            [
                'question_uid' => 'Q-EX-009',
                'category_id' => $catSoc->id,
                'subject_name' => 'CyberChef Analysis',
                'topic' => 'Encoding & Decoding',
                'question_type' => 'cyberchef_recipe',
                'difficulty' => 'Intermediate',
                'question_text' => 'Construct a CyberChef recipe that decodes the provided Base64 payload into readable ASCII text.',
                'marks' => 10,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => ['expected_output' => 'GregCyberLab'],
                'config_json' => ['laboratory_id' => $cyberchefLab?->id, 'input_data' => 'R3JlZ0N5YmVyTGFi'],
            ],
            [
                'question_uid' => 'Q-EX-010',
                'category_id' => $catSoc->id,
                'subject_name' => 'GRC & Risk Management',
                'topic' => 'Evidence & Incident Reporting',
                'question_type' => 'essay',
                'difficulty' => 'Advanced',
                'question_text' => 'Summarize three high-priority defensive controls to harden an enterprise Active Directory and container environment, explaining how each control reduces risk.',
                'marks' => 10,
                'allow_option_shuffle' => false,
                'options' => [],
                'answer_key_json' => [],
                'config_json' => [],
            ],
        ];

        $qModels = [];
        foreach ($seedQuestions as $item) {
            $q = ExamQuestion::firstOrCreate(
                ['question_uid' => $item['question_uid']],
                [
                    'category_id' => $item['category_id'],
                    'subject_name' => $item['subject_name'],
                    'topic' => $item['topic'],
                    'question_type' => $item['question_type'],
                    'difficulty' => $item['difficulty'],
                    'competency_id' => $competency?->id,
                    'question_text' => $item['question_text'],
                    'config_json' => $item['config_json'],
                    'answer_key_json' => $item['answer_key_json'],
                    'marks' => $item['marks'],
                    'partial_credit_json' => ['enabled' => true],
                    'allow_option_shuffle' => $item['allow_option_shuffle'],
                    'author_id' => $admin->id,
                    'reviewer_id' => $admin->id,
                    'status' => 'published',
                    'version_number' => 1,
                ]
            );

            if ($q->options()->count() === 0 && ! empty($item['options'])) {
                foreach ($item['options'] as $idx => $opt) {
                    ExamQuestionOption::create([
                        'exam_question_id' => $q->id,
                        'option_order' => $idx + 1,
                        'label' => chr(65 + $idx),
                        'option_text' => $opt['text'],
                        'is_correct' => $opt['correct'],
                        'weight' => $opt['correct'] ? 1.0 : 0.0,
                    ]);
                }
            }

            ExamQuestionVersion::firstOrCreate(
                ['exam_question_id' => $q->id, 'version_number' => 1],
                [
                    'snapshot_json' => $q->load('options')->toArray(),
                    'changelog' => 'Initial seeded examination item',
                    'changed_by' => $admin->id,
                ]
            );

            $qModels[$item['question_uid']] = $q;
        }

        // Seed Examination Group
        $group = ExamGroup::firstOrCreate(
            ['code' => 'GRP-CYB-2026-A'],
            [
                'name' => 'Cohort A — Cybersecurity Practitioner Examination Group',
                'course_id' => $course?->id,
                'cohort_id' => $cohort?->id,
                'description' => 'Primary sitting group for Greg & Co. ICT Hub cybersecurity cohorts.',
                'created_by' => $admin->id,
            ]
        );

        // Seed Published Hybrid Examination
        $hybridExam = Examination::firstOrCreate(
            ['exam_code' => 'EXAM-CYB-2026-01'],
            [
                'title' => 'Cybersecurity Practitioner Hybrid Certification Examination',
                'exam_mode' => 'hybrid',
                'course_id' => $course?->id,
                'cohort_id' => $cohort?->id,
                'blueprint_id' => $blueprint->id,
                'instructions' => 'Complete all Theory, Practical Lab, and CyberChef sections within the authoritative server-enforced duration. Hints are disabled during practical examination tasks.',
                'opens_at' => now()->subDay(),
                'closes_at' => now()->addMonths(6),
                'duration_minutes' => 90,
                'grace_period_minutes' => 2,
                'max_attempts' => 2,
                'pass_mark_percent' => 60,
                'randomize_questions' => true,
                'randomize_options' => true,
                'negative_marking_enabled' => false,
                'negative_mark_penalty' => 0,
                'result_release_policy' => 'after_approval',
                'monitor_focus_events' => true,
                'require_fullscreen_advisory' => true,
                'blind_marking' => false,
                'status' => 'draft',
                'version_number' => 1,
                'created_by' => $admin->id,
            ]
        );

        if ($hybridExam->sections()->count() === 0) {
            $s1 = ExamSection::create([
                'examination_id' => $hybridExam->id,
                'title' => 'Section A — Cybersecurity Theory & Analysis',
                'section_type' => 'theory',
                'selection_mode' => 'fixed',
                'weight_percent' => 60,
                'pass_mark_percent' => 50,
                'sort_order' => 1,
            ]);
            foreach (['Q-EX-001', 'Q-EX-002', 'Q-EX-003', 'Q-EX-004', 'Q-EX-005', 'Q-EX-006', 'Q-EX-007', 'Q-EX-010'] as $i => $uid) {
                ExamSectionQuestion::create(['exam_section_id' => $s1->id, 'exam_question_id' => $qModels[$uid]->id, 'sort_order' => $i + 1]);
            }

            $s2 = ExamSection::create([
                'examination_id' => $hybridExam->id,
                'title' => 'Section B — Isolated Practical Laboratory',
                'section_type' => 'practical',
                'selection_mode' => 'fixed',
                'weight_percent' => 25,
                'pass_mark_percent' => 50,
                'sort_order' => 2,
            ]);
            ExamSectionQuestion::create(['exam_section_id' => $s2->id, 'exam_question_id' => $qModels['Q-EX-008']->id, 'sort_order' => 1]);

            $s3 = ExamSection::create([
                'examination_id' => $hybridExam->id,
                'title' => 'Section C — CyberChef Practical Transformation',
                'section_type' => 'cyberchef',
                'selection_mode' => 'fixed',
                'weight_percent' => 15,
                'pass_mark_percent' => 50,
                'sort_order' => 3,
            ]);
            ExamSectionQuestion::create(['exam_section_id' => $s3->id, 'exam_question_id' => $qModels['Q-EX-009']->id, 'sort_order' => 1]);
        }

        if ($hybridExam->status !== 'published') {
            app(ExamAttemptService::class)->freezeVersion($hybridExam, $admin->id);
        }

        // Seed Practice Test (Immediate Release, Open to All Trainees)
        $practiceExam = Examination::firstOrCreate(
            ['exam_code' => 'PRAC-CYB-01'],
            [
                'title' => 'Cybersecurity Foundations CBT Practice Test',
                'exam_mode' => 'practice',
                'course_id' => $course?->id,
                'cohort_id' => $cohort?->id,
                'instructions' => 'Self-paced practice assessment with immediate objective scoring.',
                'opens_at' => now()->subDay(),
                'closes_at' => now()->addYear(),
                'duration_minutes' => 30,
                'grace_period_minutes' => 0,
                'max_attempts' => 10,
                'pass_mark_percent' => 60,
                'randomize_questions' => true,
                'randomize_options' => true,
                'negative_marking_enabled' => false,
                'negative_mark_penalty' => 0,
                'result_release_policy' => 'immediate',
                'monitor_focus_events' => false,
                'require_fullscreen_advisory' => false,
                'blind_marking' => false,
                'status' => 'draft',
                'version_number' => 1,
                'created_by' => $admin->id,
            ]
        );

        if ($practiceExam->sections()->count() === 0) {
            $ps = ExamSection::create([
                'examination_id' => $practiceExam->id,
                'title' => 'Practice Objective Drill',
                'section_type' => 'theory',
                'selection_mode' => 'fixed',
                'weight_percent' => 100,
                'pass_mark_percent' => 60,
                'sort_order' => 1,
            ]);
            foreach (['Q-EX-001', 'Q-EX-002', 'Q-EX-003', 'Q-EX-004', 'Q-EX-009'] as $i => $uid) {
                ExamSectionQuestion::create(['exam_section_id' => $ps->id, 'exam_question_id' => $qModels[$uid]->id, 'sort_order' => $i + 1]);
            }
        }

        if ($practiceExam->status !== 'published') {
            app(ExamAttemptService::class)->freezeVersion($practiceExam, $admin->id);
        }

        // Register all existing trainees for the Hybrid Examination
        foreach (Trainee::all() as $trainee) {
            ExamAssignment::firstOrCreate(
                ['examination_id' => $hybridExam->id, 'trainee_id' => $trainee->id],
                [
                    'cohort_id' => $cohort?->id,
                    'exam_group_id' => $group->id,
                    'registered_by' => $admin->id,
                    'registered_at' => now(),
                ]
            );
        }
    }
}
