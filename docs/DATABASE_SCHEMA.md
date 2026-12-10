# Database Schema Documentation
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Database Engine:** MySQL 8 (Production & Laragon LAN) / SQLite (Local Dev & PHPUnit `:memory:`)  
**Current Tables:** 106 Domain Tables + 3 Laravel System Tables (across 19 migrations)  
**Last Updated:** 2026-12-10

---

## 1. Schema Evolution Policy (Mandatory)

1. **Additive Migrations Only:** New modules MUST add new tables or nullable/defaulted columns via timestamped forward migrations. Never drop or recreate existing tables in production.
2. **Zero Data Loss:** Never delete rows from `users`, `trainees`, `instructors`, `cohorts`, `enrolments`, `lab_sessions`, `trainee_worksheet_responses`, `evidence_records`, `assessment_results`, `instructor_feedback`, or `activity_audit_logs`.
3. **MySQL & SQLite Parity:** Every migration must remain compatible with both MySQL 8 (Hostinger/Laragon) and SQLite (PHPUnit test suite). Avoid engine-specific raw SQL without driver checks.

---

## 2. Existing v2.0 Relational Schema (26 Domain Tables)

### Domain A: Identity, RBAC & System Governance
*Migration:* `0001_01_01_000000_create_users_table.php`, `2026_12_04_000001_create_roles_and_profiles_tables.php`

| Table | Key Columns | Relationships & Indexes |
| :--- | :--- | :--- |
| `roles` | `id`, `slug` (unique), `name`, `description`, `permissions_json` | 4 seeded slugs: `super_admin`, `training_admin`, `instructor`, `trainee` |
| `users` | `id`, `role_id` (FK -> `roles`), `name`, `email` (unique), `password`, `status` (indexed: `active`/`pending`/`suspended`), `phone`, `last_login_at`, `deleted_at` | `belongsTo(Role)`, `hasOne(Trainee)`, `hasOne(Instructor)`, SoftDeletes |
| `trainees` | `id`, `user_id` (unique FK -> `users`), `trainee_code` (unique), `organization`, `rank_or_title`, `phone`, `status` | `belongsTo(User)`, `belongsToMany(Cohort)`, `hasMany(LabSession)`, `hasMany(AssessmentResult)` |
| `instructors` | `id`, `user_id` (unique FK -> `users`), `staff_code` (unique), `specialization`, `department`, `bio` | `belongsTo(User)`, `hasMany(Cohort)`, `hasMany(InstructorFeedback)` |
| `system_settings` | `id`, `key` (unique), `value`, `group` (indexed) | Branding, assessment defaults, registration toggle, offline LAN flag |

### Domain B: Courses, Cohorts & Enrolments
*Migration:* `2026_12_04_000002_create_courses_cohorts_enrolments_tables.php`

| Table | Key Columns | Relationships & Indexes |
| :--- | :--- | :--- |
| `courses` | `id`, `code` (unique), `title`, `description`, `level`, `duration_weeks`, `is_active`, `created_by` (FK -> `users`), `deleted_at` | `hasMany(Cohort)`, `hasMany(Laboratory)` |
| `cohorts` | `id`, `course_id` (FK), `code` (unique), `name`, `instructor_id` (FK -> `instructors`), `start_date`, `end_date`, `competency_threshold` (default 75), `is_active`, `deleted_at` | `belongsTo(Course)`, `belongsTo(Instructor)`, `hasMany(Enrolment)` |
| `enrolments` | `id`, `cohort_id` (FK), `trainee_id` (FK), `enrolled_at`, `status` | Unique `(cohort_id, trainee_id)` |

### Domain C: Laboratories, Components & Simulation Blueprints
*Migration:* `2026_12_04_000003_create_laboratories_and_simulation_tables.php`

| Table | Key Columns | Relationships & Indexes |
| :--- | :--- | :--- |
| `laboratories` | `id`, `course_id` (FK), `lab_type` (`core_simulator`/`cyberchef`, indexed), `domain_tag` (indexed), `lab_code` (unique), `title`, `slug` (unique), `summary`, `difficulty`, `estimated_minutes`, `max_score` (100), `competency_threshold` (75), `is_published`, `sort_order`, `deleted_at` | `belongsTo(Course)`, `hasMany(LabVersion)`, `hasOne(CyberChefExercise)` |
| `cohort_laboratory_assignments` | `id`, `cohort_id` (FK), `laboratory_id` (FK), `allowed_modes_json`, `time_limit_minutes`, `due_at`, `assigned_by` (FK -> `users`) | Unique `(cohort_id, laboratory_id)` |
| `lab_versions` | `id`, `laboratory_id` (FK), `version_number`, `status`, `changelog`, `default_time_limit_minutes`, `published_at`, `created_by` | Unique `(laboratory_id, version_number)` |
| `lab_components` | `id`, `component_key` (unique), `name`, `category` (indexed), `icon`, `description`, `default_properties_json`, `allowed_ports_json`, `is_active` | 21 seeded virtual equipment & security artifacts |
| `component_configurations` | `id`, `lab_version_id` (FK), `lab_component_id` (FK), `node_uid`, `label`, `position_x`, `position_y`, `config_json`, `is_locked`, `is_initial` | Unique `(lab_version_id, node_uid)` |
| `lab_scenarios` | `id`, `lab_version_id` (unique FK), `brief_markdown`, `learning_objectives_json`, `required_equipment_json`, `required_tools_json`, `guided_steps_json`, `expected_actions_json`, `valid_transitions_json`, `simulated_data_json`, `success_conditions_json`, `remediation_actions_json`, `hints_json` | 1-to-1 with `lab_versions` |
| `simulated_devices` | `id`, `lab_scenario_id` (FK), `device_uid`, `hostname`, `device_type`, `ip_address` (indexed), `subnet_mask`, `gateway`, `mac_address`, `os_banner`, `vlan_id`, `is_online`, `metadata_json` | Unique `(lab_scenario_id, device_uid)` |
| `simulated_services` | `id`, `simulated_device_id` (FK), `port`, `protocol`, `service_name`, `banner`, `state`, `vulnerability_tag`, `response_payload_json` | Index `(simulated_device_id, port, protocol)` |

### Domain D: Worksheets, Isolated Sessions, Evidence, Assessments & Audit Logs
*Migration:* `2026_12_04_000004_create_worksheets_sessions_assessments_tables.php`

| Table | Key Columns | Relationships & Indexes |
| :--- | :--- | :--- |
| `worksheet_templates` | `id`, `lab_version_id` (unique FK), `title`, `instructions`, `sections_json` | 1-to-1 with `lab_versions` |
| `worksheet_questions` | `id`, `worksheet_template_id` (FK), `section_key`, `question_order`, `question_type`, `prompt`, `config_json`, `answer_key_json`, `max_marks`, `assessment_category` | Supports `table`, `mcq`, `dropdown`, `checkboxes`, `short_text`, `long_text`, `matching`, `classification`, `evidence_drop` |
| `lab_sessions` | `id`, `laboratory_id` (FK), `lab_version_id` (FK), `trainee_id` (FK), `cohort_id` (nullable FK), `learning_mode`, `status`, `started_at`, `submitted_at`, `expires_at`, `elapsed_seconds`, `progress_percent`, `attempt_number`, `hints_used_count` | Index `(trainee_id, laboratory_id, status)` — strictly isolated per trainee |
| `workspace_states` | `id`, `lab_session_id` (FK), `state_version`, `nodes_json`, `edges_json`, `firewall_rules_json`, `simulation_flags_json`, `is_snapshot`, `snapshot_label`, `saved_at` | Versioned snapshots per session |
| `trainee_worksheet_responses` | `id`, `lab_session_id` (FK), `worksheet_question_id` (FK), `response_json`, `attached_evidence_ids_json`, `auto_score`, `instructor_score`, `is_correct` | Unique `(lab_session_id, worksheet_question_id)` |
| `command_history` | `id`, `lab_session_id` (FK), `tool_name`, `command_text`, `output_text`, `exit_code`, `matched_objective_key`, `executed_at` | Complete immutable CLI & tool log |
| `evidence_records` | `id`, `lab_session_id` (FK), `evidence_uid`, `source_tool`, `title`, `summary`, `payload_json`, `is_verified`, `captured_at` | Unique `(lab_session_id, evidence_uid)` |
| `assessment_criteria` | `id`, `lab_version_id` (FK), `category`, `criterion_key`, `description`, `rule_json`, `max_marks`, `sort_order` | Unique `(lab_version_id, criterion_key)` |
| `assessment_results` | `id`, `lab_session_id` (unique FK), `trainee_id` (FK), `laboratory_id` (FK), `component_score`, `procedure_score`, `evidence_score`, `worksheet_score`, `recommendations_score`, `total_score`, `max_score`, `percentage`, `competency_threshold`, `status`, `is_overridden`, `override_score`, `override_justification`, `breakdown_json`, `assessed_by` (FK), `assessed_at` | Index `(trainee_id, laboratory_id, status)` |
| `instructor_feedback` | `id`, `assessment_result_id` (FK), `lab_session_id` (FK), `instructor_id` (FK), `feedback_text`, `rubric_notes_json` | Assessor qualitative feedback trail |
| `activity_audit_logs` | `id`, `user_id` (nullable FK), `action` (indexed), `subject_type`, `subject_id`, `ip_address`, `user_agent`, `context_json`, `created_at` | Append-only governance & security log |

### Domain E: CyberChef Practical Laboratory Module (Additive Migration 2026-12-04)
*Migration:* `2026_12_04_000005_create_cyberchef_laboratory_tables.php`

| Table | Key Columns | Relationships & Indexes |
| :--- | :--- | :--- |
| `cyberchef_exercises` | `id`, `laboratory_id` (unique FK), `lab_version_id` (FK), `exercise_code` (unique `CC-01`..`CC-15`), `category` (indexed), `required_operations_json`, `recommended_operations_json`, `approved_datasets_json`, `default_recipe_json`, `expected_outputs_json`, `rubric_config_json`, `instructor_reference_solution_json`, `artifacts_json`, `allow_custom_input` | 1-to-1 with `laboratories`; stores configurable 100-mark rubrics & staff-only reference solutions |
| `cyberchef_recipe_versions` | `id`, `lab_session_id` (FK), `version_number`, `input_dataset_key`, `input_snapshot`, `recipe_json`, `output_snapshot`, `output_sha256`, `step_outputs_json`, `is_submitted` (indexed), `is_reset_point`, `label`, `saved_at` | Index `(lab_session_id, version_number)` — versioned recipe snapshots per session |

*Laravel Framework Tables:* `password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.

---

## 3. Core Entity Relationship Diagram (v2.0)

```mermaid
erDiagram
    ROLES ||--o{ USERS : assigns
    USERS ||--o| TRAINEES : profile
    USERS ||--o| INSTRUCTORS : profile
    COURSES ||--o{ COHORTS : runs
    COURSES ||--o{ LABORATORIES : contains
    INSTRUCTORS ||--o{ COHORTS : leads
    COHORTS ||--o{ ENROLMENTS : includes
    TRAINEES ||--o{ ENROLMENTS : enrolled_in
    LABORATORIES ||--o{ LAB_VERSIONS : versions
    LAB_VERSIONS ||--|| LAB_SCENARIOS : defines
    LAB_VERSIONS ||--|| WORKSHEET_TEMPLATES : defines
    LAB_VERSIONS ||--o{ ASSESSMENT_CRITERIA : evaluates
    TRAINEES ||--o{ LAB_SESSIONS : launches
    LAB_SESSIONS ||--o{ WORKSPACE_STATES : persists
    LAB_SESSIONS ||--o{ COMMAND_HISTORY : logs
    LAB_SESSIONS ||--o{ EVIDENCE_RECORDS : captures
    LAB_SESSIONS ||--|| ASSESSMENT_RESULTS : scores
    ASSESSMENT_RESULTS ||--o{ INSTRUCTOR_FEEDBACK : receives
```

---

## 4. Planned Additive Tables for Progressive Expansion (Blueprints Only — Not Yet Migrated)

| Expansion Phase | Planned Additive Tables / Columns | Anchor Foreign Keys |
| :--- | :--- | :--- |
| **Phase 1 (Foundations)** | `notifications` (Laravel standard UUID notifications table); optional `laboratories.lab_type` (`core_simulator` / `cyberchef`) & `laboratories.domain_tag` | `users.id`, `laboratories.id` |
| **Phase 2 (CyberChef)** | `cyberchef_artifacts` (harmless downloadable sample files & SHA-256 digests per lab version) | `lab_versions.id` |
| **Phase 4 (LMS)** | `course_modules`, `lessons`, `lesson_resources`, `lesson_completions`, `course_announcements`, `discussion_threads`, `discussion_replies` | `courses.id`, `cohorts.id`, `laboratories.id`, `trainees.id`, `users.id` |
| **Phase 5 (CBT & Practical Exams)** | `question_banks`, `bank_questions`, `exams`, `exam_sections`, `exam_attempts`, `exam_answers`, `exam_practical_links` | `courses.id`, `cohorts.id`, `trainees.id`, `laboratories.id`, `lab_sessions.id` |
| **Phase 7 (Evidence Portfolio & Competency)** | `competency_frameworks`, `competency_domains`, `competency_mappings`, `portfolio_entries`, `portfolio_reviews` | `trainees.id`, `evidence_records.id`, `laboratories.id`, `exams.id`, `instructors.id` |
| **Phase 8 (Virtual SOC)** | `soc_scenarios`, `soc_alerts`, `soc_incidents`, `soc_playbooks`, `soc_case_notes`, `soc_timeline_events` | `cohorts.id`, `trainees.id`, `instructors.id`, `evidence_records.id` |
| **Phase 9 (Challenges & CTF)** | `ctf_events`, `ctf_challenges`, `ctf_submissions`, `ctf_hint_unlocks` | `cohorts.id`, `trainees.id`, `laboratories.id` |
| **Phase 10 (Certificates)** | `certificate_templates`, `certificates` | `courses.id`, `cohorts.id`, `trainees.id`, `users.id` |

---

## Implemented Additive LMS Schema (`2026_12_04_000006` & `2026_12_04_000007`)

- **Extended Existing Table:** `courses` (added nullable `category_id`, `status`, `version_number`, `learning_objectives_json`, `prerequisites_json`, `estimated_hours`, `start_date`, `end_date`, `published_at`, `gradebook_weights_json`, `mandatory_competency_ids_json`, `min_passing_score`).
- **22 New Additive Tables:** `lms_course_categories`, `lms_course_versions`, `lms_modules`, `lms_lessons`, `lms_course_enrolments`, `lms_lesson_progress`, `lms_pathways`, `lms_pathway_items`, `lms_resources`, `lms_assignments`, `lms_assignment_submissions`, `lms_quizzes`, `lms_quiz_attempts`, `lms_discussion_threads`, `lms_discussion_posts`, `lms_discussion_subscriptions`, `lms_training_sessions`, `lms_attendance_records`, `lms_competencies`, `lms_trainee_competencies`, `lms_notifications`, `lms_certificates`.

---

## Implemented Additive Examination Centre Schema (`2026_12_05_000001` & `2026_12_05_000002`)

- **Reused Existing Spine Tables:** `users`, `trainees`, `courses`, `cohorts`, `laboratories`, `lab_sessions`, `assessment_results`, `lms_competencies`, `system_settings`.
- **24 New Additive Tables:**
  - *Question Bank, Builder & Registration (`2026_12_05_000001`):* `exam_question_categories`, `exam_questions`, `exam_question_versions`, `exam_question_options`, `exam_blueprints`, `examinations`, `exam_versions`, `exam_sections`, `exam_section_questions`, `exam_groups`, `exam_assignments`, `exam_accommodations`.
  - *Attempts, Grading, Moderation, Results & Audit (`2026_12_05_000002`):* `exam_attempts`, `exam_attempt_questions`, `exam_candidate_responses`, `exam_practical_sessions`, `exam_cyberchef_sessions`, `exam_rubrics`, `exam_criterion_scores`, `exam_moderations`, `exam_results`, `exam_result_releases`, `exam_incidents`, `exam_audit_events`.

---

## Implemented Additive Virtual SOC Schema (`2026_12_05_000003` & `2026_12_05_000004`)

- **Reused Existing Spine Tables:** `users`, `trainees`, `cohorts`, `system_settings`, `activity_audit_logs`, `CyberChefEngine`.
- **14 New Additive Tables:**
  - *Environment & Telemetry (`2026_12_05_000003`):* `soc_organizations`, `soc_assets`, `soc_scenarios`, `soc_sessions`, `soc_security_events`, `soc_alerts`, `soc_threat_indicators`.
  - *Incidents, Rules, Playbooks, Evidence & Assessment (`2026_12_05_000004`):* `soc_playbooks`, `soc_mitre_techniques`, `soc_detection_rules`, `soc_incidents`, `soc_incident_notes`, `soc_evidence_items`, `soc_assessments`.

---

## Implemented Additive Cybersecurity Challenges & CTF Schema (`2026_12_05_000005`)

- **Reused Existing Spine Tables:** `users`, `trainees`, `cohorts`, `laboratories`, `lms_competencies`, `system_settings`, `activity_audit_logs`.
- **8 New Additive Tables:** `ctf_events`, `ctf_teams`, `ctf_team_members`, `ctf_profiles`, `ctf_challenges`, `ctf_hint_unlocks`, `ctf_submissions`, `ctf_solves`.

---

## Implemented Additive Digital Evidence Portfolio Schema (`2026_12_05_000006`)

- **Reused Existing Spine Tables:** `trainees`, `users`, `courses`, `laboratories`, `examinations`, `lab_sessions`, `soc_sessions`, `lms_competencies`, `lms_trainee_competencies`, `assessment_results`, `exam_results`, `soc_assessments`, `activity_audit_logs`.
- **4 New Additive Tables:** `portfolio_evidence_records`, `portfolio_collections`, `portfolio_collection_items`, `portfolio_reviews`.

---

## Implemented Dashboard & Analytics Performance Indexes (`2026_12_05_000007`)

- Added composite indexes across `lab_sessions`, `assessment_results`, `exam_attempts`, `exam_results`, `lms_assignment_submissions`, and `lms_attendance_records` to keep role-specific dashboards and multi-dimensional analytics queries fast on both MySQL 8 and SQLite.

---

## Implemented Additive Official GCHQ CyberChef Schema (`2026_12_06_000001`)

- **6 New Additive Tables:** `cyberchef_operation_policies`, `cyberchef_datasets`, `cyberchef_saved_recipes`, `cyberchef_exercise_versions`, `cyberchef_cohort_assignments`, `cyberchef_usage_logs`.

---

## Implemented Additive Independent Trainee Sandbox Schema (`2026_12_10_000001`)

- **Extended Existing Table:** `lab_sessions` (added `is_sandbox` boolean default `false` indexed, `sandbox_title` string(160) nullable, `sandbox_notes` text nullable, `sandbox_template` string(40) nullable).
- **Hidden System Template:** Lazily creates non-published `SANDBOX-00` (`lab_type = 'sandbox_template'`, `is_published = false`) so personal sandbox projects reuse `WorkspaceState`, `CommandHistory`, and `EvidenceRecord` with zero pollution of formal LMS labs, gradebook, instructor queues, or analytics.
