# Master Development Plan
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Baseline:** v2.0 (`checkpoint/v2.0-pre-expansion-audit`, commit `d97f285`)  
**Last Updated:** 2026-12-04

---

## 1. Strategic Objective

Progressively enhance the existing v2.0 **Greg & Co. Cybersecurity Practical Training Simulator** into a unified, offline-capable institutional platform encompassing:

1. **50 Core Cybersecurity Practical Laboratories** (6 existing + 44 new progressive labs).
2. **Official Locally Hosted CyberChef Integration** (zero internet/CDN dependency, full interactive recipe UI).
3. **15 Dedicated CyberChef Practical Exercises** (integrated with worksheets, evidence capture, and 100-mark assessment).
4. **Modern Cybersecurity Learning Management System (LMS)** (structured modules, lessons, learning resources, progress tracking, announcements, discussions).
5. **Modern CBT & Practical Examination Engine** (question banks, timed CBT exams, CSV bulk import/export, practical + theory hybrid exams, proctoring/anti-cheat controls, item analytics).
6. **Virtual Security Operations Centre (Virtual SOC)** (shared alert queue, triage workflow, playbooks, case management, escalation, SLA metrics).
7. **Cybersecurity Challenges & Capture The Flag (CTF) Module** (defensive/investigative flags, hints, cohort scoreboards, anti-bruteforce throttling).
8. **Digital Evidence Portfolio** (cross-lab trainee evidence locker, chain-of-custody metadata, assessor verification, PDF/ZIP portfolio export).
9. **Competency-Based Assessment Framework** (multi-source competency matrix aggregating Practical Labs + CyberChef + CBT Exams + Virtual SOC + CTF).
10. **Course Completion & Competency Certificates** (verifiable serial numbers, QR verification endpoint, institutional DomPDF templates).
11. **Enhanced Role-Based Dashboards** (tailored telemetry for Super Admin, Training Admin, Instructor, Trainee).
12. **Advanced Reporting & Analytics** (cohort heatmaps, competency gap radar, exam item difficulty, instructor moderation logs, broadsheets).
13. **Local Area Network (LAN) Offline Deployment Hardening** (one-command offline packaging, automated MySQL backup scripts, multi-workstation concurrency tuning).

---

## 2. Governing Engineering Rules

- **Zero Rebuild:** Never recreate working v2.0 modules. Extend cleanly via additive migrations, new services, and modular Inertia pages.
- **Zero Data Loss:** Never drop or truncate trainee records, lab sessions, worksheet responses, evidence records, assessment results, or audit logs.
- **Zero Dead UI:** No placeholder pages, stub routes, or non-functional buttons.
- **Shared Core Invariant:** Every phase must reuse existing `users`, `roles`, `trainees`, `instructors`, `courses`, `cohorts`, `enrolments`, `AssessmentEngine`, `EvidenceRecord`, `AuditService`, and the forthcoming shared `NotificationService`.
- **Completion Gate:** A phase is marked Done only after backend, frontend, RBAC permissions, interactive validation, regression tests, and `docs/` updates are all verified.

---

## 3. Recommended Progressive Development Sequence

The sequence below minimizes integration risk by establishing **foundation hardening** and **shared cross-cutting services** (Notifications, Code Splitting, Dynamic Assessment Rules, Legacy Cleanup) BEFORE adding large feature modules.

```mermaid
flowchart LR
    P0["Phase 0: Audit & Baseline Checkpoint (DONE)"]
    P1["Phase 1: Core Hardening & Shared Foundations"]
    P2["Phase 2: Official Local CyberChef + 15 CyberChef Labs"]
    P3["Phase 3: Core Practical Labs Expansion (LAB-07 to LAB-25)"]
    P4["Phase 4: Modern Cybersecurity LMS"]
    P5["Phase 5: CBT & Practical Examination Engine"]
    P6["Phase 6: Core Practical Labs Expansion (LAB-26 to LAB-50)"]
    P7["Phase 7: Digital Evidence Portfolio & Competency Matrix"]
    P8["Phase 8: Virtual Security Operations Centre (SOC)"]
    P9["Phase 9: Cybersecurity Challenges & CTF Module"]
    P10["Phase 10: Certificates, Role Dashboards & Advanced Analytics"]
    P11["Phase 11: LAN Offline Packaging, Load Testing & Final QA"]

    P0 --> P1 --> P2 --> P3 --> P4 --> P5 --> P6 --> P7 --> P8 --> P9 --> P10 --> P11
```

---

## 4. Detailed Phase Breakdown

### Phase 0 — Existing Application Audit, Checkpoint & Documentation (COMPLETED)
- Full codebase, database, dependency, route, and security audit.
- Git checkpoint tag `checkpoint/v2.0-pre-expansion-audit` at `d97f285`.
- Safe backup procedure documented and local snapshot verified.
- Creation of all 10 `docs/` manuals and updated root `AGENTS.md`.

### Phase 1 — Core Platform Hardening & Shared Foundations (Prerequisites)
*Resolves critical audit findings before scaling to 65+ labs and 7 new modules:*
- Archive/remove 15 orphaned legacy v1 controllers (`KI-001`) so class names (`CourseController`, `ExamController`, `CertificateController`, etc.) do not collide with new modules.
- Implement shared **Notification System** (`notifications` table + `NotificationService` + navbar notification bell in `AuthenticatedLayout.tsx`) required by all downstream modules.
- Parameterize `AssessmentEngine` firewall rules (`source`, `destination`, `protocol` from `rule_json` instead of hardcoded `203.0.113.10`/`198.51.100.30` — `KI-002`).
- Scope instructor views (`SimulatorController`, `InstructorController`, `ReportController`) to assigned cohorts with optional cross-cohort admin visibility (`KI-003`).
- Add debounced worksheet auto-save (`KI-004`) and Vite code-splitting for `Workspace.tsx` (`KI-005`).
- Add modular Lab Definition Architecture (`database/seeders/labs/` per-domain PHP/JSON registries) so 50+ labs remain maintainable without a 10,000-line single seeder.
- Add bulk selection & CRUD controls for Admin management cards (users, labs, courses, cohorts) with safe soft-delete protection.

### Phase 2 — Official Locally Hosted CyberChef Integration + 15 CyberChef Practical Labs
- Bundle official upstream **GCHQ CyberChef** static single-page build locally under `public/tools/cyberchef/` (100% offline, unmodified interactive recipe dropdowns & argument controls).
- Create dedicated `CyberChef` launcher & split-screen **CyberChef Lab Workspace** integrating official CyberChef (iframe + `postMessage`/evidence capture bridge) alongside the existing right-hand `WorksheetPanel`, session timer, sample training artifact files (harmless JPEGs with fictional EXIF, encoded logs, hex/Base64/XOR payloads), and 100-mark `AssessmentEngine`.
- Implement and test **15 dedicated CyberChef Practical Exercises** (`CC-01` through `CC-15`, mapped in [LAB_INVENTORY.md](file:///c:/laragon/www/greg-cyberlab-simulator/docs/LAB_INVENTORY.md)).

### Phase 3 — Core Practical Laboratories Wave 1 (`LAB-07` to `LAB-25`: 19 New Labs)
- Expand simulation engine capabilities where required (VLAN tagging, DHCP/DNS spoofing simulation, TLS/PKI certificate chain inspector, SQLi/XSS safe sandbox request tester, Windows/Linux hardening checklist engine).
- Implement 19 practical labs covering Network Architecture & Segmentation (`LAB-07` to `LAB-12`), Linux & Windows Endpoint Hardening (`LAB-13` to `LAB-18`), and Web & Application Security Fundamentals (`LAB-19` to `LAB-25`).
- Full regression verification across `LAB-01` to `LAB-25`.

### Phase 4 — Modern Cybersecurity Learning Management System (LMS)
- Additive tables: `course_modules`, `lessons`, `lesson_resources`, `lesson_completions`, `course_announcements`, `discussion_threads`, `discussion_replies`.
- Structured curriculum tree per `courses` record linking lessons directly to prerequisite `laboratories` (`LAB-*`, `CC-*`) and upcoming CBT exams.
- Offline local file viewer (PDF slides, lab manuals, markdown notes, diagrams) with trainee progress percentages synced to `Dashboard` and `Reports`.

### Phase 5 — Modern CBT & Practical Examination Engine
- Additive tables: `question_banks`, `bank_questions`, `exams`, `exam_sections`, `exam_attempts`, `exam_answers`, `exam_practical_links`.
- Supports timed MCQ, multi-select, true/false, short-answer, scenario-based items, **and linked timed Practical Simulator Labs** in a single composite examination.
- Bulk CSV question import, randomized question/option pools, per-attempt countdown with server-side deadline enforcement, tab-switch/focus audit telemetry (non-invasive), automated grading, item-difficulty analytics, and CSV/PDF result export.

### Phase 6 — Core Practical Laboratories Wave 2 (`LAB-26` to `LAB-50`: 25 New Labs)
- Implement remaining 25 practical labs covering Cryptography & PKI (`LAB-26` to `LAB-30`), Digital Forensics & Incident Response (`LAB-31` to `LAB-38`), Vulnerability Management & Governance/OPSEC (`LAB-39` to `LAB-44`), and Advanced Multi-Stage Defense & Cloud/Zero-Trust Simulation (`LAB-45` to `LAB-50`).
- Brings core practical laboratory catalog to the full **50 core practical laboratories** (+ 15 CyberChef labs = **65 total practical exercises**).

### Phase 7 — Digital Evidence Portfolio & Competency-Based Assessment Matrix
- Additive tables: `competency_frameworks`, `competency_domains`, `competency_mappings`, `portfolio_entries`, `portfolio_reviews`.
- Unifies `evidence_records` captured across all 65 labs, Virtual SOC cases, and practical exams into a curated trainee **Digital Evidence Portfolio** with SHA-256 integrity digests, assessor endorsements, and PDF export.
- Maps every lab, CyberChef exercise, CBT exam, SOC case, and CTF challenge to competency domains (NIST NICE / Institutional Greg & Co. Framework) to compute real-time **Competency-Based Assessment** readiness.

### Phase 8 — Virtual Security Operations Centre (Virtual SOC)
- Additive tables: `soc_scenarios`, `soc_alerts`, `soc_incidents`, `soc_playbooks`, `soc_case_notes`, `soc_timeline_events`.
- Interactive Tier-1 / Tier-2 SOC Console: live synthetic alert stream, MITRE ATT&CK technique tagging, alert correlation into incidents, playbook step execution, containment actions (isolate simulated host, block simulated IP, revoke simulated token), MTTD/MTTR metrics, and assessor grading.

### Phase 9 — Cybersecurity Challenges & Capture The Flag (CTF) Module
- Additive tables: `ctf_events`, `ctf_challenges`, `ctf_submissions`, `ctf_hint_unlocks`.
- Defensive, forensic, log-analysis, crypto/CyberChef, network PCAP, and OPSEC challenges using deterministic flag hashes (`GCH{...}`), rate-limited submission endpoints, dynamic/static scoring, progressive hint penalties, and cohort leaderboards.

### Phase 10 — Course Completion & Competency Certificates, Role Dashboards & Advanced Analytics
- Additive tables: `certificate_templates`, `certificates` (with unique verification codes + public `/verify-certificate/{code}` lookup + QR code embedded in DomPDF).
- Automatic eligibility evaluation based on LMS completion + Practical Lab competency + CBT Exam threshold, with Admin/Instructor issuance & revocation audit logs.
- Role-specific upgraded Dashboards (Super Admin operational health, Training Admin enrolment & completion funnels, Instructor grading queue & at-risk trainees, Trainee learning path & competency radar).
- Advanced Analytics views with Chart.js heatmaps, longitudinal cohort comparisons, and institutional examination broadsheets combining Labs + Exams + SOC + CTF.

### Phase 11 — Offline LAN Deployment Packaging, Performance & Final QA
- MySQL indexing & query optimization audit for 50–100 concurrent LAN trainees.
- Automated backup & restore CLI scripts (Windows PowerShell for Laragon + Bash for Linux/Hostinger).
- Complete E2E verification, security penetration self-audit against `SECURITY_REQUIREMENTS.md`, and final documentation sign-off.
