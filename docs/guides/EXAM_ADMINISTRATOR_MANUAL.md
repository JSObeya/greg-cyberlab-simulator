# Examination Administrator Manual — Greg & Co. CyberLab Examination Centre

**Audience:** Super Administrators & Training Administrators  
**Menu Entry:** Top Bar → `Examination Centre`

## 1. Governance & Global Settings
1. Navigate to **Examination Centre → Examination Settings** (`/exams/settings`).
2. Configure the authoritative institution timezone (default `Africa/Lagos`), default submission grace period (in minutes), and default focus-event indicator policy.
3. All examination timers are computed strictly server-side (`server_expires_at`) and cannot be altered by client browser clock manipulation.

## 2. Candidate Registration, Groups & Accommodations
1. Open **Examination Centre → Examination Groups** (`/exams/groups`) to organize sitting batches linked to existing `courses` and `cohorts`.
2. Open **Examination Centre → Candidate Registration** (`/exams/registrations`) to register entire cohorts or individual trainees for published examinations.
3. Under **Approved Accommodations & Extended Time**, grant authorized extra minutes and accessibility notes for eligible candidates; every approval is written to `exam_accommodations` and `exam_audit_events`.

## 3. Version Freezing & Result Release Policies
- Always click **Publish & Freeze** in **Examination Builder** (`/exams/builder`) before opening a sitting. Freezing captures an immutable snapshot in `exam_versions` so later question-bank edits never mutate active or historical candidate attempts.
- Supported release policies: `immediate`, `after_close`, `after_approval`, `scheduled`, and `no_review`.
- Approve and release results board-wide via **Examination Broadsheets → Approve & Release Results**.

## 4. Official 11-Column Broadsheets & Audit Logs
- Navigate to **Examination Centre → Examination Broadsheets** (`/exams/broadsheets`) and filter by examination, cohort, or competency status.
- Export official broadsheets (`S/N | Registration Number | Full Name | Cohort | Theory Score | Practical Score | CyberChef Score | Total | Percentage | Grade | Competency Status`) in **CSV** (formula-injection neutralized), **Excel (`.xls`)**, **Editable Word (`.doc`)**, or **Landscape PDF** (100% offline via DomPDF).
- Review immutable records in **Examination Centre → Audit Logs** (`/exams/audit-logs`).
