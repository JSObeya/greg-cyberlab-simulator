# Database Migration & Schema Evolution Report
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Report Date:** 2026-12-05  
**Total Migrations:** 17 (3 Laravel base + 14 additive domain migrations)  
**Total Domain Tables:** 100 Domain Tables + 3 Laravel System Tables

---

## 1. Additive Non-Destructive Compliance Audit
Every expansion migration strictly adheres to the platform non-destructive data-preservation invariant:
- **Zero destructive commands:** No migration drops, truncates, or alters existing trainee data columns destructively.
- **MySQL 8 & SQLite Parity:** All 17 migrations verified clean on SQLite (`:memory:` and file-backed) and use standard Laravel Blueprint types without engine-specific raw DDL.
- **Clean Down Methods:** Every migration implements deterministic reverse `down()` logic for safe staging rollback testing.

---

## 2. Complete Migration Inventory

| # | Migration File | Domain / Phase | Tables / Changes Added |
| :-: | :--- | :--- | :--- |
| 1 | `0001_01_01_000000_create_users_table` | Laravel Base | `users`, `password_reset_tokens`, `sessions` |
| 2 | `0001_01_01_000001_create_cache_table` | Laravel Base | `cache`, `cache_locks` |
| 3 | `0001_01_01_000002_create_jobs_table` | Laravel Base | `jobs`, `job_batches`, `failed_jobs` |
| 4 | `2026_12_04_000001_create_roles_and_profiles_tables` | v2.0 Identity & RBAC | `roles`, `trainees`, `instructors`, `system_settings`, extends `users` |
| 5 | `2026_12_04_000002_create_courses_cohorts_enrolments_tables` | v2.0 Academic Spine | `courses`, `cohorts`, `enrolments` |
| 6 | `2026_12_04_000003_create_laboratories_and_simulation_tables` | v2.0 Labs & Simulation | `laboratories`, `cohort_laboratory_assignments`, `lab_versions`, `lab_components`, `component_configurations`, `lab_scenarios`, `simulated_devices`, `simulated_services` |
| 7 | `2026_12_04_000004_create_worksheets_sessions_assessments_tables` | v2.0 Sessions & Grading | `worksheet_templates`, `worksheet_questions`, `lab_sessions`, `workspace_states`, `trainee_worksheet_responses`, `command_history`, `evidence_records`, `assessment_criteria`, `assessment_results`, `instructor_feedback`, `activity_audit_logs` |
| 8 | `2026_12_04_000005_create_cyberchef_laboratory_tables` | Phase 2A CyberChef | `cyberchef_exercises`, `cyberchef_recipe_versions`, additive `laboratories.lab_type` & `domain_tag` |
| 9 | `2026_12_04_000006_create_lms_courses_lessons_and_pathways_tables` | Phase 4 LMS Core | Extends `courses` (nullable cols); adds `lms_course_categories`, `lms_course_versions`, `lms_modules`, `lms_lessons`, `lms_course_enrolments`, `lms_lesson_progress`, `lms_pathways`, `lms_pathway_items`, `lms_resources` |
| 10 | `2026_12_04_000007_create_lms_assessments_engagement_and_certificates_tables` | Phase 4 LMS Engagement | `lms_assignments`, `lms_assignment_submissions`, `lms_quizzes`, `lms_quiz_attempts`, `lms_discussion_threads`, `lms_discussion_posts`, `lms_discussion_subscriptions`, `lms_training_sessions`, `lms_attendance_records`, `lms_competencies`, `lms_trainee_competencies`, `lms_notifications`, `lms_certificates` |
| 11 | `2026_12_05_000001_create_exam_centre_bank_and_builder_tables` | Phase 5 Exam Builder | `exam_question_categories`, `exam_questions`, `exam_question_versions`, `exam_question_options`, `exam_blueprints`, `examinations`, `exam_versions`, `exam_sections`, `exam_section_questions`, `exam_groups`, `exam_assignments`, `exam_accommodations` |
| 12 | `2026_12_05_000002_create_exam_centre_attempts_grading_audit_tables` | Phase 5 Exam Delivery | `exam_attempts`, `exam_attempt_questions`, `exam_candidate_responses`, `exam_practical_sessions`, `exam_cyberchef_sessions`, `exam_rubrics`, `exam_criterion_scores`, `exam_moderations`, `exam_results`, `exam_result_releases`, `exam_incidents`, `exam_audit_events` |
| 13 | `2026_12_05_000003_create_virtual_soc_environment_and_telemetry_tables` | Phase 8 Virtual SOC | `soc_organizations`, `soc_assets`, `soc_scenarios`, `soc_sessions`, `soc_security_events`, `soc_alerts`, `soc_threat_indicators` |
| 14 | `2026_12_05_000004_create_virtual_soc_incidents_rules_and_assessment_tables` | Phase 8 SOC Response | `soc_playbooks`, `soc_mitre_techniques`, `soc_detection_rules`, `soc_incidents`, `soc_incident_notes`, `soc_evidence_items`, `soc_assessments` |
| 15 | `2026_12_05_000005_create_ctf_challenges_tables` | Phase 9 CTF Challenges | `ctf_events`, `ctf_teams`, `ctf_team_members`, `ctf_profiles`, `ctf_challenges`, `ctf_hint_unlocks`, `ctf_submissions`, `ctf_solves` |
| 16 | `2026_12_05_000006_create_digital_evidence_portfolio_tables` | Phase 7 Evidence Portfolio | `portfolio_evidence_records`, `portfolio_collections`, `portfolio_collection_items`, `portfolio_reviews` |
| 17 | `2026_12_05_000007_add_dashboard_and_analytics_performance_indexes` | Phase 10 Analytics Indexes | 8 composite performance indexes across 6 high-traffic tables |

---

## 3. Production Migration Procedure
```bash
# 1. Always capture a verified backup BEFORE running migrations
php artisan cyberlab:backup --label=pre_migrate
# 2. Run additive forward migrations ONLY (NEVER migrate:fresh / db:wipe!)
php artisan migrate --force
# 3. Clear & re-cache configuration/routes
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
```
