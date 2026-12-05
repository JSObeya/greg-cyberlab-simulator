# Assessor Operations Manual
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Audience:** Practical Assessors, Examination Graders, Moderators, Competency Evaluators & Senior Instructors  
**Authorized Roles:** `instructor`, `training_admin`, `super_admin`  
**Last Updated:** 2026-12-05

---

## 1. Assessor Role & Governance Principles

Assessors evaluate practical cybersecurity competency across four integrated evidence streams in the Greg & Co. platform:
1. **Practical Simulation Laboratories & CyberChef Exercises** (`LAB-01`–`LAB-06`, `LAB-26`–`LAB-50`, `CC-01`–`CC-15`).
2. **Examination Centre Manual Marking & Second-Assessor Moderation** (analytical essays, case studies, incident reports, and hybrid exam reviews).
3. **LMS Assignments & Competency Standards** (practical deliverables, rubric grading, safety verification, and competency sign-off).
4. **Digital Evidence Portfolio & Virtual SOC Analyst Reports** (evidence authenticity verification, redaction hygiene, and versioned correction workflows).

**Core Governance Invariants:**
- **Zero Unaudited Overrides:** Every manual score adjustment, rubric override, moderation adjustment, or portfolio decision requires a written justification and is recorded permanently in the append-only `activity_audit_logs` table.
- **No Auto-Completion Inflation:** Opening a lesson, launching a lab, or saving a draft recipe never awards full competency marks automatically; assessors verify genuine evidence before sign-off.
- **Strict Trainee Isolation & Privacy:** Assessors only inspect records authorized to their role. Sensitive artifacts (private keys, real credentials) are automatically redacted by `PortfolioSanitizerService`.

---

## 2. Starting Your Shift — The Assessor Dashboard

Navigate to **Analytics & Reports → Assessor Dashboard** (`/dashboard/assessor`) or switch directly from the top navigation bar.

The Assessor Dashboard displays four real-time operational KPIs and prioritized action queues:
- **Unreviewed Lab Submissions:** Submitted practical laboratory and CyberChef sessions awaiting review or rubric verification.
- **Manual Exam Responses Pending:** Subjective examination answers (essays, scenario analyses, short-answer explanations) waiting for rubric marking.
- **Portfolio Evidence Pending Review:** Trainee-submitted or auto-harvested portfolio items in `submitted` or `needs_correction` state.
- **Reassessments & Competency Sign-Offs:** Trainees currently marked `Not Yet Competent` or `In Progress` who have submitted new evidence.

---

## 3. Practical Laboratory & CyberChef Rubric Assessment

**Navigation:** **Analytics & Reports → Lab Assessments Queue** (`/instructor/assessments`)

### 3.1 Automated 100-Mark Rubric Structure
- **Core Simulation Laboratories:**
  - Component / Topology Configuration: `20` marks
  - Procedure / Remediation Controls: `30` marks
  - Captured Digital Evidence: `25` marks
  - Structured Worksheet Accuracy: `15` marks
  - Security Recommendations & Justification: `10` marks
- **CyberChef Exercises (`CC-01`–`CC-15`):**
  - Common Rubric: `10 / 20 / 25 / 25 / 20` (Recipe accuracy, step verification, SHA-256 output integrity, worksheet analysis, cybersecurity explanation).
  - Exercise-Specific Rubric (`CC-15` and configurable per exercise): `10 / 15 / 20 / 30 / 25`.

### 3.2 Conducting a Review & Justified Override
1. Open the submitted session from **Lab Assessments Queue** (`/instructor/assessments`).
2. Inspect:
   - Saved topology snapshot / firewall or hardening configuration state.
   - Simulated terminal command history (confirming safe RFC 5737/1918/2606 methodology).
   - Captured evidence records (`evidence_records`) and CyberChef recipe versions (`cyberchef_recipe_versions`).
   - Completed structured worksheet fields.
3. If an adjustment to the deterministic score is warranted (for example, awarding partial credit for a sound written defense recommendation):
   - Enter the revised `override_score` (`0`–`100`).
   - Provide a mandatory `override_reason` explaining the criterion-level rationale.
   - Submit. The system preserves the original deterministic score alongside the overridden score, records your user ID and timestamp, and logs the event to `activity_audit_logs`.

---

## 4. Examination Centre Manual Marking & Second-Assessor Moderation

**Navigation:** **Examination Centre → Manual Grading** (`/exams/grading`) and **Examination Moderation** (`/exams/moderation`)

### 4.1 Marking Subjective Examination Responses
1. Filter pending responses by Examination and Question.
2. Read the candidate's response alongside the official **Marking Guide / Rubric** (visible only to authorized staff, never exposed to candidates).
3. Enter the `manual_score` (validated server-side to `[0, max_marks]`) and a clear `grader_comment`.
4. Save. Once all manual responses for an attempt are graded, `ExamGradingService` automatically recalculates the attempt's total score, percentage, pass/fail status, and grade band.

### 4.2 Second-Assessor Moderation
1. Open **Examination Moderation** (`/exams/moderation`) and select the candidate attempt.
2. Review both automated objective scores (MCQ, Multiple Response, True/False, Numerical, Matching, Ordering, Simulated Terminal, CyberChef `execute()`, Isolated Practical Lab) and primary assessor manual scores.
3. Record a moderation decision (`approved`, `adjusted`, or `flagged_for_review`), any `adjusted_score`, and mandatory `moderation_notes`.
4. **Result Release Control:** Candidate results remain hidden under `after_approval` policy until an authorized instructor/administrator explicitly clicks **Release Results** (`POST /exams/examinations/{examination}/release-results`), which then feeds the authoritative `ExamResult` into the unified LMS Gradebook.

---

## 5. LMS Assignments & Competency Evaluation

**Navigation:**
- **Cybersecurity LMS → Assignments** (`/lms/assignments`)
- **Cybersecurity LMS → Competency Tracker** (`/lms/competencies`)

### 5.1 Grading LMS Assignments
1. Review each trainee's written response, attached private submission file (downloaded securely through authorized storage routes), and linked practical `LabSession` evidence.
2. Enter the numeric score (`0`–`max_marks`) and constructive feedback.
3. The graded score feeds directly into the `assignment` pillar of the unified LMS Gradebook (`LmsGradebookService`).

### 5.2 Evaluating Competencies
1. Open **Competency Tracker** (`/lms/competencies`) and select a competency standard (mapped to courses, practical labs, CyberChef exercises, and exams).
2. Review the trainee's supporting evidence across labs, exams, and portfolio entries.
3. Select the authoritative status (`not_started`, `in_progress`, `competent`, or `not_yet_competent`), record the verified score, check **Safety Verified** (confirming adherence to ethical sandbox rules), and enter `assessor_notes`.
4. Every competency evaluation updates the trainee's **Demonstrated Practical Skills** and **Outstanding Competency Requirements** in their printable Digital Evidence Portfolio.

---

## 6. Digital Evidence Portfolio & Virtual SOC Review

**Navigation:**
- **Digital Evidence Portfolio → Instructor Review** (`/portfolio/review`)
- **Virtual SOC → Analyst Reports** (`/soc/reports`)

### 6.1 Reviewing Digital Evidence Portfolio Items
1. Inspect evidence records across all 14 supported categories (worksheets, topology snapshots, terminal histories, Nmap/PCAP findings, crypto verifications, CyberChef recipes, security configs, incident reports, risk registers, forensic reports, chain-of-custody forms, instructor assessments, capstones).
2. Verify the record's **SHA-256 Integrity Hash** and confirm that no unredacted secrets appear.
3. Choose one of three review outcomes with mandatory comments:
   - **`approved`**: Locks the evidence as verified and optionally updates the mapped competency status.
   - **`needs_correction`**: Prompts the trainee to submit a new **immutable version** (`v2`, `v3`, ...) while preserving `v1` permanently for audit inspection.
   - **`rejected`**: Marks the evidence invalid with clear remediation guidance.

### 6.2 Reviewing Virtual SOC Analyst Reports
1. Open **Virtual SOC → Analyst Reports** (`/soc/reports`) to review trainee triage accuracy (true positives vs. false positives), MITRE ATT&CK mapping, detection rule precision, 7-stage incident lifecycle evidence justifications, and the 100-mark 7-dimension SOC Analyst Performance score.
2. Save instructor/assessor feedback (`POST /soc/assessments/{assessment}/feedback`) for the trainee's record and export the offline PDF report when required for cohort reviews.

---

## 7. Quick Reference — Assessor URLs

| Workflow | Route |
| :--- | :--- |
| Assessor Dashboard | `/dashboard/assessor` |
| Lab & CyberChef Assessments Queue | `/instructor/assessments` |
| Examination Manual Grading | `/exams/grading` |
| Examination Moderation | `/exams/moderation` |
| LMS Assignments Queue | `/lms/assignments` |
| LMS Competency Tracker | `/lms/competencies` |
| Digital Evidence Portfolio Review | `/portfolio/review` |
| Virtual SOC Analyst Reports | `/soc/reports` |
| Institutional Analytics & Broadsheets | `/analytics` & `/reports` |
