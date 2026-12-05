# Module Integration Map
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Last Updated:** 2026-12-05 (Capstone Integration Completed)

---

## 1. Shared Platform Spine (Single Source of Truth)

Every existing and future module MUST integrate with the shared platform services below instead of creating parallel user tables, separate auth guards, duplicate reporting pipelines, or isolated audit tables:

| Shared Core Service / Entity | Current Implementation | Status |
| :--- | :--- | :--- |
| **Authentication & Session** | Laravel Breeze + `sessions` DB driver + CSRF + `auth` middleware | Active (v2.0) |
| **User Accounts & Profiles** | `users`, `trainees`, `instructors` | Active (v2.0) |
| **Roles & Permissions (RBAC)** | `roles` (4 slugs) + `EnsureRole` middleware (`role:...`) | Active (v2.0) |
| **Courses, Cohorts & Enrolments** | `courses`, `cohorts`, `enrolments`, `cohort_laboratory_assignments` | Active (v2.0) |
| **Assessment Engine** | `App\Services\Simulation\AssessmentEngine` + `assessment_results` + `instructor_feedback` | Active (v2.0) |
| **Evidence Service** | `evidence_records` (session-scoped artifacts with `evidence_uid` + JSON payload) | Active (v2.0) |
| **Audit Logging** | `App\Services\AuditService` -> `activity_audit_logs` | Active (v2.0) |
| **Reporting & Exports** | `ReportController` + Chart.js + DomPDF + CSV StreamedResponse | Active (v2.0) |
| **Notification System** | `lms_notifications` + `LmsNotificationService` + UI Bell counter in `AuthenticatedLayout.tsx` | **Active (Phase 4+)** |
| **Navigation & Design System** | `AuthenticatedLayout.tsx` (single-row grouped menus: Dashboard, Cybersecurity LMS, Examination Centre, Virtual SOC, Cybersecurity Challenges, Digital Evidence Portfolio, Analytics & Reports, Administration — zero duplicate links) | **Active (Capstone Unified)** |

---

## 2. Cross-Module Integration Matrix

| Expansion Module | Auth & Roles | Cohort / Course Link | Assessment & Scoring Link | Evidence & Portfolio Link | Notification Triggers | Audit Log Events | Reporting / Broadsheet Link |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **50 Core Practical Labs** | `role:...,trainee` + session isolation | `laboratories.course_id` + `cohort_laboratory_assignments` | `AssessmentEngine` (100-mark rubric + instructor override) | `evidence_records` -> dragged to Worksheet -> Portfolio | Lab assigned, lab submitted, instructor feedback posted | `simulator.session_launched`, `submitted`, `reset`, `instructor_override` | Reports dashboard, Session PDF, Cohort Broadsheet |
| **CyberChef Practical Lab (15 Exercises — ACTIVE)** | Same `lab_sessions` isolation; reference solutions restricted to staff | Stored as `laboratories` (`lab_type = cyberchef`, course `CYB-CC-201`) + `cyberchef_exercises` | `CyberChefAssessmentService` (5-pillar 100-mark configurable rubric + server-side deterministic re-execution) -> `assessment_results` | Server-verified recipes & SHA-256 outputs saved in `cyberchef_recipe_versions` & `evidence_records` | Exercise graded / feedback recorded | `cyberchef.session_launched`, `reset`, `submitted`, `rubric_updated` | Integrated into Instructor Review, Broadsheet, Session PDF & CSV |
| **Cybersecurity LMS** | 4-role RBAC (Admin/Instructor author, Trainee consume) | Anchored to `courses` & `cohorts` | Lesson completion feeds overall course readiness | Lab links inside lessons launch `simulator.launch` directly | New announcement, module published, reply posted | `lms.lesson_published`, `lms.announcement_posted` | Course completion funnel on Dashboard & Reports |
| **CBT & Practical Exam Engine** | 4-role RBAC; trainee restricted to enrolled cohort exams | Anchored to `courses` & `cohorts` (`exam_practical_links` -> `laboratories`) | Composite score: CBT auto-grade + linked `AssessmentResult` | Practical exam sub-sessions store `evidence_records` | Exam scheduled, exam graded, results released | `exam.started`, `exam.submitted`, `exam.csv_imported`, `exam.focus_warning` | Exam item analytics, CSV export, combined Broadsheet |
| **Virtual SOC** | 4-role RBAC; cohort-scoped analyst queues | `soc_scenarios.cohort_id` | SOC SLA + containment accuracy -> Competency Matrix | Triaged alerts & containment logs link to `evidence_records` | Critical alert escalated, case reviewed by instructor | `soc.alert_claimed`, `soc.containment_action`, `soc.incident_closed` | MTTD/MTTR SOC charts in Reports |
| **Challenges & CTF** | 4-role RBAC; rate-limited flag submit | `ctf_events.cohort_id` | Points feed optional competency bonus & leaderboard | Optional write-up attached to Evidence Portfolio | CTF event opened/closed, podium badge earned | `ctf.flag_submitted`, `ctf.hint_unlocked` | CTF Cohort Leaderboard & CSV export |
| **Digital Evidence Portfolio** | Trainee owns portfolio; Instructor/Admin verify | Scoped by `trainee_id` & `cohort_id` | Assessor endorsements contribute to competency sign-off | Curated index over `evidence_records` with SHA-256 digests | Portfolio endorsement completed | `portfolio.entry_added`, `portfolio.verified`, `portfolio.exported` | Portfolio Verification PDF |
| **Competency Certificates** | Admin/Instructor issue/revoke; Public `/verify-certificate/{code}` | Anchored to `course_id`, `cohort_id`, `trainee_id` | Auto-checks LMS + Labs + CBT + SOC competency thresholds | Embeds verified competency domain summary | Certificate issued to trainee | `certificate.issued`, `certificate.revoked` | Institutional Certification Register & PDF |

---

## 3. Integration Architecture Diagram

```mermaid
flowchart TB
    Core["Shared Core Spine\n(Users • 4 Roles • Trainees • Instructors • Cohorts • Courses • AuditService • NotificationService)"]

    LMS["LMS Module\n(Modules, Lessons, Resources)"]
    Sim["Practical Lab Simulator\n(50 Core Labs • 5-Zone Workspace)"]
    CC["Local CyberChef Module\n(Official Offline Build + 15 Labs)"]
    CBT["CBT & Practical Exams\n(Question Bank + Hybrid Timed Exams)"]
    SOC["Virtual SOC\n(Alerts, Playbooks, Incidents)"]
    CTF["Challenges & CTF\n(Flags, Hints, Scoreboards)"]

    Assess["Unified Assessment & Competency Engine"]
    Port["Digital Evidence Portfolio"]
    Cert["Certificates & Verification (QR/PDF)"]
    Rep["Reports, Analytics & Broadsheets"]

    Core --> LMS
    Core --> Sim
    Core --> CC
    Core --> CBT
    Core --> SOC
    Core --> CTF

    LMS -->|"Prerequisites & Launch Links"| Sim
    LMS -->|"Prerequisites & Launch Links"| CC
    CBT -->|"Practical Exam Sub-Sessions"| Sim
    Sim --> Assess
    CC --> Assess
    CBT --> Assess
    SOC --> Assess
    CTF --> Assess

    Sim --> Port
    CC --> Port
    SOC --> Port

    Assess --> Cert
    Assess --> Rep
    Port --> Cert
```

---

## 4. Implemented Unified Navigation (`AuthenticatedLayout.tsx`)

Duplicate top-level links were consolidated during Capstone Integration into a clean, single-row grouped dropdown bar with matching responsive mobile drawer and role-based filtering:

- **Dashboard** (`dashboard`)
- **Cybersecurity LMS** *(16 role-filtered items including Practical Laboratories)*
- **CyberChef Laboratory** *(13 role-filtered items: Dashboard, Official GCHQ CyberChef v10.19.4 Free Workspace, Guided Practical Exercises, Recipe Library, My Saved Recipes, Data Encoding & Decoding, Cryptography & Hashing, Digital Forensics, Threat Intelligence Analysis, CyberChef Assessments, Worksheets, Results, and staff-only Instructor Management)*
- **Examination Centre** *(18 role-filtered items)*
- **Virtual SOC** *(13 role-filtered items)*
- **Cybersecurity Challenges** *(4 role-filtered items)*
- **Digital Evidence Portfolio** *(4 role-filtered items)*
- **Analytics & Reports** *(Institutional Analytics, Reports & Broadsheets, Lab Assessments Queue, Invigilator Dashboard, Assessor Dashboard)*
- **Administration** *(Admin-only: Users & Approvals, Curriculum & Cohorts, System Settings)*
- **Notification Bell** + Profile + Sign Out
