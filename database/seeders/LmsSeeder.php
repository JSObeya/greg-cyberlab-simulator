<?php

namespace Database\Seeders;

use App\Models\Cohort;
use App\Models\Course;
use App\Models\Instructor;
use App\Models\Laboratory;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAttendanceRecord;
use App\Models\Lms\LmsCompetency;
use App\Models\Lms\LmsCourseCategory;
use App\Models\Lms\LmsCourseEnrolment;
use App\Models\Lms\LmsCourseVersion;
use App\Models\Lms\LmsDiscussionThread;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsModule;
use App\Models\Lms\LmsNotification;
use App\Models\Lms\LmsPathway;
use App\Models\Lms\LmsPathwayItem;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsResource;
use App\Models\Lms\LmsTrainingSession;
use App\Models\Trainee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class LmsSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'superadmin@gregicthub.test')->first();
        $instructorUser = User::where('email', 'instructor@gregicthub.test')->first();
        $instructor = Instructor::where('user_id', $instructorUser?->id)->first();
        $trainees = Trainee::with('user')->get();
        $cohort = Cohort::where('code', 'GCH-2026-ALPHA')->first();

        // 1. Course Categories
        $categories = [
            ['slug' => 'network-defense', 'name' => 'Network Security & Perimeter Defense', 'description' => 'Packet analysis, firewalls, DNS/ARP/DHCP, VPNs.'],
            ['slug' => 'web-appsec', 'name' => 'Web, API & Secure Coding', 'description' => 'OWASP Top 10, SQLi/XSS prevention, sessions, API security.'],
            ['slug' => 'soc-dfir', 'name' => 'SOC Operations & Digital Forensics', 'description' => 'Threat intelligence, MITRE ATT&CK, memory, metadata & stego DFIR.'],
            ['slug' => 'systems-iam', 'name' => 'Systems Hardening, IAM & Active Directory', 'description' => 'Linux permissions, Windows GPO, AD, RBAC, PKI.'],
            ['slug' => 'cloud-ai-grc', 'name' => 'Cloud, Containers, AI Security & GRC', 'description' => 'Cloud IAM, containers, responsible AI, governance & compliance.'],
            ['slug' => 'awareness-exec', 'name' => 'Cybersecurity Awareness & Leadership', 'description' => 'Office professionals, military/security personnel, ICT admins.'],
        ];
        $catMap = [];
        foreach ($categories as $idx => $cat) {
            $catMap[$cat['slug']] = LmsCourseCategory::updateOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name'], 'description' => $cat['description'], 'sort_order' => $idx + 1]
            );
        }

        // 2. Enrich primary course CYB-PRAC-101 + seed 2 additional LMS courses
        $mainCourse = Course::firstOrCreate(
            ['code' => 'CYB-PRAC-101'],
            ['title' => 'Applied Cybersecurity & Defensive Operations Practicum', 'level' => 'Intermediate', 'duration_weeks' => 6, 'is_active' => true, 'created_by' => $admin?->id]
        );
        $mainCourse->update([
            'category_id' => $catMap['network-defense']->id,
            'status' => 'published',
            'estimated_hours' => 60,
            'published_at' => $mainCourse->published_at ?? now(),
            'learning_objectives_json' => [
                'Design and defend segmented enterprise networks using firewalls, VPNs, DNS, ARP, and DHCP security controls.',
                'Audit web applications, APIs, IAM policies, and endpoints using OWASP and defensive hardening practices.',
                'Conduct digital forensics, CyberChef transformations, threat intelligence correlation, and GRC control audits.',
            ],
            'prerequisites_json' => ['Basic TCP/IP networking familiarity', 'Ethical cybersecurity sandbox conduct agreement'],
            'min_passing_score' => 75,
        ]);

        LmsCourseVersion::updateOrCreate(
            ['course_id' => $mainCourse->id, 'version_number' => 1],
            ['snapshot_json' => ['title' => $mainCourse->title, 'version' => 1], 'changelog' => 'Initial LMS release', 'published_by' => $admin?->id, 'published_at' => now()]
        );

        $awarenessCourse = Course::updateOrCreate(
            ['code' => 'CYB-AWR-100'],
            [
                'category_id' => $catMap['awareness-exec']->id,
                'title' => 'Cybersecurity Awareness for Office & Operational Personnel',
                'description' => 'Practical defensive hygiene covering phishing triage, strong authentication, safe AI use, and incident reporting.',
                'level' => 'Foundation', 'duration_weeks' => 2, 'estimated_hours' => 10,
                'status' => 'published', 'is_active' => true, 'published_at' => now(),
                'learning_objectives_json' => ['Spot phishing indicators and report suspicious emails safely.', 'Apply MFA, password hygiene, and confidential data handling with AI tools.'],
                'created_by' => $admin?->id,
            ]
        );

        // Enrol existing trainees in CYB-PRAC-101
        foreach ($trainees as $t) {
            LmsCourseEnrolment::firstOrCreate(
                ['course_id' => $mainCourse->id, 'trainee_id' => $t->id],
                ['cohort_id' => $cohort?->id, 'enrolled_by' => $admin?->id, 'status' => 'active', 'progress_percent' => 0, 'enrolled_at' => now()]
            );
        }

        // 3. Modules & Multi-Block Starter Lessons on CYB-PRAC-101
        $mod1 = LmsModule::updateOrCreate(
            ['course_id' => $mainCourse->id, 'title' => 'Module 1: Defensive Networking, Email Auth & Web Hardening'],
            ['description' => 'Core defensive architecture, protocol telemetry, and OWASP prevention.', 'sort_order' => 1, 'is_published' => true]
        );
        $mod2 = LmsModule::updateOrCreate(
            ['course_id' => $mainCourse->id, 'title' => 'Module 2: Digital Forensics, CyberChef & GRC Operations'],
            ['description' => 'Evidence acquisition, safe data transformation, ATT&CK mapping, and compliance auditing.', 'sort_order' => 2, 'is_published' => true]
        );

        $lab30 = Laboratory::where('lab_code', 'LAB-30')->first();
        $cc01 = Laboratory::where('lab_code', 'CC-01')->first();

        LmsLesson::updateOrCreate(
            ['course_id' => $mainCourse->id, 'slug' => 'defensive-sandbox-foundations'],
            [
                'lms_module_id' => $mod1->id,
                'title' => 'Lesson 1.1: Ethical Sandbox Rules & Defensive Web/Network Hardening',
                'summary' => 'Understand isolated RFC 5737/1918 lab rules, OWASP Top 10 defensive controls, and evidence capture workflows.',
                'estimated_minutes' => 25,
                'sort_order' => 1,
                'is_published' => true,
                'completion_rules_json' => ['required_activities' => ['reviewed_content'], 'min_knowledge_check_score' => 70],
                'blocks_json' => [
                    ['id' => 'b1', 'type' => 'learning_objective', 'title' => 'Lesson Learning Objective', 'content' => 'Apply safe isolated lab boundaries and connect OWASP defensive controls to practical simulator worksheets.'],
                    ['id' => 'b2', 'type' => 'warning_notice', 'title' => 'Mandatory Safety Guardrail', 'content' => 'Never run scanners or probes against external IPs or live production networks. All Greg & Co. labs operate strictly inside fictional RFC 5737/1918/2606 ranges.'],
                    ['id' => 'b3', 'type' => 'terminal_example', 'title' => 'Simulated Diagnostic Example', 'content' => "dig @192.0.2.53 portal.greg-corp.example A\nss -tuln"],
                    ['id' => 'b4', 'type' => 'knowledge_check', 'title' => 'Quick Knowledge Check', 'content' => 'Which defense is the primary OWASP-recommended control against SQL Injection?', 'options' => ['Parameterized queries (prepared statements)', 'CSS display:none', 'Enabling APP_DEBUG=true'], 'correct_answer' => 'Parameterized queries (prepared statements)'],
                    ['id' => 'b5', 'type' => 'practical_lab_link', 'title' => 'Hands-On Practical Lab', 'content' => 'Complete LAB-30: Web Application Security Fundamentals', 'reference_id' => $lab30?->id],
                    ['id' => 'b6', 'type' => 'lesson_summary', 'title' => 'Lesson Summary', 'content' => 'Always verify security posture before and after applying controls while confirming functional regression tests remain green.'],
                ],
            ]
        );

        LmsLesson::updateOrCreate(
            ['course_id' => $mainCourse->id, 'slug' => 'cyberchef-and-forensic-evidence'],
            [
                'lms_module_id' => $mod2->id,
                'title' => 'Lesson 2.1: CyberChef Transformations & Forensic Chain of Custody',
                'summary' => 'Distinguish encoding, hashing, encryption, and steganography while preserving original evidence hashes.',
                'estimated_minutes' => 30,
                'sort_order' => 1,
                'is_published' => true,
                'completion_rules_json' => ['required_activities' => ['reviewed_content'], 'min_knowledge_check_score' => 70],
                'blocks_json' => [
                    ['id' => 'b21', 'type' => 'learning_objective', 'title' => 'Objective', 'content' => 'Use the offline CyberChef workbench to safely decode indicators and verify SHA-256 integrity hashes.'],
                    ['id' => 'b22', 'type' => 'cyberchef_link', 'title' => 'Offline CyberChef Lab', 'content' => 'Launch CC-01 through CC-15 in the dedicated CyberChef Laboratory', 'reference_id' => $cc01?->id],
                    ['id' => 'b23', 'type' => 'knowledge_check', 'title' => 'Forensic Integrity Check', 'content' => 'Does Base64 encoding provide cryptographic confidentiality?', 'options' => ['No — Base64 is reversible representation without a secret key', 'Yes — Base64 is stronger than AES-256-GCM'], 'correct_answer' => 'No — Base64 is reversible representation without a secret key'],
                ],
            ]
        );

        // 4. All 9 Required Configurable Learning Pathways
        $pathwaysData = [
            ['code' => 'PW-01', 'title' => 'Beginner Cybersecurity Pathway', 'audience' => 'Beginners & Career Starters', 'level' => 'Foundation', 'desc' => 'Networking basics, Linux permissions, CyberChef CC-01..CC-06, and core defensive hygiene.'],
            ['code' => 'PW-02', 'title' => 'Intermediate Cybersecurity Pathway', 'audience' => 'Junior Security Analysts', 'level' => 'Intermediate', 'desc' => 'DNS/ARP/DHCP/TCP-IP security, OWASP Web/API/SQLi/XSS defense, and Windows GPO hardening.'],
            ['code' => 'PW-03', 'title' => 'Advanced Cybersecurity Pathway', 'audience' => 'Senior Security Engineers', 'level' => 'Advanced', 'desc' => 'Active Directory Tier-0 defense, PKI, Cloud/Container hardening, AI security, and GRC auditing.'],
            ['code' => 'PW-04', 'title' => 'Cybersecurity Awareness for Office Professionals', 'audience' => 'Office & Corporate Staff', 'level' => 'Foundation', 'desc' => 'Phishing recognition, email auth awareness, password/MFA hygiene, and safe enterprise AI usage.'],
            ['code' => 'PW-05', 'title' => 'Network Security Specialist Pathway', 'audience' => 'Network Engineers & Defenders', 'level' => 'Intermediate', 'desc' => 'LAB-01..LAB-04, LAB-26..LAB-29 (DNS, ARP, DHCP, TCP/IP), LAB-40 VPN, and firewall hardening.'],
            ['code' => 'PW-06', 'title' => 'Digital Forensics & Incident Investigation Pathway', 'audience' => 'DFIR Analysts', 'level' => 'Intermediate', 'desc' => 'CyberChef CC-07..CC-15, LAB-44 Memory DFIR, LAB-45 Metadata DFIR, and LAB-46 Steganography Detection.'],
            ['code' => 'PW-07', 'title' => 'Security Operations Centre (SOC) Analyst Training', 'audience' => 'SOC Tier-1 & Tier-2 Analysts', 'level' => 'Intermediate', 'desc' => 'SIEM triage, LAB-42 Threat Intelligence & IOCs, LAB-43 MITRE ATT&CK Defensive Mapping, and IR reporting.'],
            ['code' => 'PW-08', 'title' => 'Cybersecurity for Military and Security Personnel', 'audience' => 'Military, Defence & Security Personnel', 'level' => 'Intermediate', 'desc' => 'OPSEC, secure remote VPN access, PKI trust chains, Active Directory defense, and incident containment.'],
            ['code' => 'PW-09', 'title' => 'Cybersecurity for ICT Administrators', 'audience' => 'System, Network & Cloud Administrators', 'level' => 'Intermediate', 'desc' => 'RBAC & least privilege, Linux permissions, Windows GPO, AD, Email SPF/DKIM/DMARC, Cloud & Container security.'],
        ];

        foreach ($pathwaysData as $idx => $pw) {
            $pathway = LmsPathway::updateOrCreate(
                ['code' => $pw['code']],
                [
                    'title' => $pw['title'],
                    'slug' => strtolower($pw['code']).'-'.Str::slug($pw['title']),
                    'target_audience' => $pw['audience'],
                    'description' => $pw['desc'],
                    'level' => $pw['level'],
                    'is_sequential' => true,
                    'is_published' => true,
                    'sort_order' => $idx + 1,
                    'created_by' => $admin?->id,
                ]
            );
            if ($pathway->items()->count() === 0) {
                LmsPathwayItem::create(['lms_pathway_id' => $pathway->id, 'item_type' => 'course', 'item_id' => $idx === 3 ? $awarenessCourse->id : $mainCourse->id, 'title' => $idx === 3 ? $awarenessCourse->title : $mainCourse->title, 'sort_order' => 1, 'is_mandatory' => true]);
                LmsPathwayItem::create(['lms_pathway_id' => $pathway->id, 'item_type' => 'laboratory', 'item_id' => $lab30?->id, 'title' => 'Practical Simulator Labs', 'sort_order' => 2, 'is_mandatory' => true]);
                LmsPathwayItem::create(['lms_pathway_id' => $pathway->id, 'item_type' => 'cyberchef', 'item_id' => $cc01?->id, 'title' => 'Dedicated CyberChef Exercises', 'sort_order' => 3, 'is_mandatory' => true]);
            }
        }

        // 5. Offline Sample Resource in Private Local Storage
        $sampleRelPath = 'private/lms/resources/greg_cyberlab_defensive_checklist_v1.txt';
        Storage::disk('local')->put($sampleRelPath, "GREG & CO. ICT HUB — DEFENSIVE SECURITY CHECKLIST v1.0\n1. Verify RFC 5737/1918/2606 sandbox isolation.\n2. Capture before/after evidence cards with SHA-256 integrity.\n3. Enforce least privilege, MFA, parameterized queries, and CSP.\n");

        LmsResource::updateOrCreate(
            ['title' => 'Greg & Co. Defensive Lab Hardening Checklist'],
            [
                'course_id' => $mainCourse->id,
                'category' => 'security_checklists',
                'description' => 'Offline-hosted practical hardening checklist for trainees across networking, web, OS, and cloud labs.',
                'file_path' => $sampleRelPath,
                'original_filename' => 'greg_cyberlab_defensive_checklist_v1.txt',
                'mime_type' => 'text/plain',
                'file_size_bytes' => Storage::disk('local')->size($sampleRelPath),
                'version_label' => '1.0',
                'version_history_json' => [['version' => '1.0', 'uploaded_by' => 'System Seeder', 'at' => now()->toIso8601String()]],
                'access_scope' => 'all_authenticated',
                'uploaded_by' => $admin?->id,
            ]
        );

        // 6. Sample Assignment, Quiz, Discussion, Attendance Session & Competencies
        LmsAssignment::updateOrCreate(
            ['course_id' => $mainCourse->id, 'title' => 'Practical Report: Multi-Tier Web & Network Hardening'],
            [
                'instructions' => 'Submit a concise defensive report summarizing your remediation in LAB-30 or LAB-31 and attach your Practical Lab session evidence.',
                'due_at' => now()->addWeeks(2),
                'max_marks' => 100,
                'accepted_file_types_json' => ['pdf', 'docx', 'txt', 'md', 'csv', 'json', 'png', 'jpg'],
                'max_file_size_mb' => 10,
                'allow_resubmission' => true,
                'submission_mode' => 'individual',
                'is_published' => true,
                'created_by' => $instructorUser?->id ?? $admin?->id,
            ]
        );

        LmsQuiz::updateOrCreate(
            ['course_id' => $mainCourse->id, 'title' => 'Module 1 Defensive Cybersecurity Theory Quiz'],
            [
                'quiz_type' => 'theory_quiz',
                'instructions' => 'Answer all defensive cybersecurity questions carefully. Results feed directly into the unified LMS Gradebook.',
                'time_limit_minutes' => 20,
                'max_marks' => 100,
                'pass_mark' => 70,
                'is_published' => true,
                'scheduled_at' => now(),
                'questions_json' => [
                    ['id' => 'q1', 'prompt' => 'Which cookie flag prevents client-side JavaScript from reading a session cookie via document.cookie?', 'options' => ['HttpOnly', 'Expires', 'Domain'], 'correct_answer' => 'HttpOnly'],
                    ['id' => 'q2', 'prompt' => 'Which Layer 2 switch feature drops unauthorized DHCP offers on untrusted ports?', 'options' => ['DHCP Snooping', 'Port Mirroring', 'SNMPv1'], 'correct_answer' => 'DHCP Snooping'],
                ],
                'created_by' => $instructorUser?->id ?? $admin?->id,
            ]
        );

        if ($instructorUser) {
            LmsDiscussionThread::firstOrCreate(
                ['course_id' => $mainCourse->id, 'title' => 'Welcome to CYB-PRAC-101 — Lab Q&A Guidelines'],
                [
                    'cohort_id' => $cohort?->id,
                    'author_id' => $instructorUser->id,
                    'body' => 'Ask questions about lab concepts, commands, and troubleshooting methodology here. Never share examination answers or private submissions.',
                    'is_pinned' => true,
                ]
            );
        }

        $session = LmsTrainingSession::updateOrCreate(
            ['course_id' => $mainCourse->id, 'title' => 'Week 1 Practical Induction & Sandbox Safety Briefing'],
            [
                'cohort_id' => $cohort?->id,
                'session_date' => now()->toDateString(),
                'start_time' => '09:00',
                'end_time' => '12:00',
                'location' => 'Greg & Co. CyberLab Room A',
                'instructor_id' => $instructor?->id,
            ]
        );
        if ($trainees->isNotEmpty()) {
            LmsAttendanceRecord::firstOrCreate(
                ['lms_training_session_id' => $session->id, 'trainee_id' => $trainees->first()->id],
                ['status' => 'present', 'comments' => 'Verified physical attendance in Room A', 'marked_by' => $instructorUser?->id ?? $admin?->id, 'audit_history_json' => [['from' => 'unmarked', 'to' => 'present', 'at' => now()->toIso8601String()]]]
            );
        }

        $competencies = [
            ['code' => 'COMP-NET-01', 'title' => 'Enterprise Network Protocol Defense (DNS/ARP/DHCP/VPN)', 'domain' => 'Network Security', 'min' => 75],
            ['code' => 'COMP-APP-02', 'title' => 'OWASP Web, SQLi, XSS, Session & API Hardening', 'domain' => 'Application Security', 'min' => 75],
            ['code' => 'COMP-IAM-03', 'title' => 'RBAC, Linux Permissions, Windows GPO, AD & PKI Administration', 'domain' => 'Identity & Systems', 'min' => 75],
            ['code' => 'COMP-DFIR-04', 'title' => 'CyberChef, Threat Intel, ATT&CK & Digital Forensics Triage', 'domain' => 'SOC & DFIR', 'min' => 75],
            ['code' => 'COMP-GRC-05', 'title' => 'Cloud, Container, Responsible AI & GRC Audit Governance', 'domain' => 'Cloud & GRC', 'min' => 75],
        ];
        foreach ($competencies as $c) {
            LmsCompetency::updateOrCreate(
                ['code' => $c['code']],
                [
                    'title' => $c['title'],
                    'domain' => $c['domain'],
                    'performance_criteria' => 'Demonstrate repeatable, verified defensive remediation and accurate technical reporting.',
                    'required_knowledge' => 'Protocol/OWASP/IAM/DFIR defensive concepts covered in course lessons.',
                    'required_skills' => 'Hands-on configuration, verification, and evidence collection inside isolated simulator labs.',
                    'evidence_requirements' => 'Submitted lab worksheets, verified evidence cards, and passing theory/practical grades.',
                    'minimum_score' => $c['min'],
                    'mandatory_safety_requirements' => 'Zero real external scanning, zero host OS tampering, strict RFC 5737/1918/2606 compliance.',
                    'mapped_course_ids_json' => [$mainCourse->id],
                ]
            );
        }

        if ($trainees->isNotEmpty() && $trainees->first()->user_id) {
            LmsNotification::firstOrCreate(
                ['user_id' => $trainees->first()->user_id, 'title' => 'Welcome to Greg & Co. Cybersecurity LMS'],
                [
                    'category' => 'new_course',
                    'body' => 'Explore your enrolled courses, 9 learning pathways, 31 practical labs, and 15 CyberChef exercises from the Cybersecurity LMS menu.',
                    'action_url' => '/lms/dashboard',
                    'is_read' => false,
                ]
            );
        }
    }
}
