# Cybersecurity LMS — Administrator Guide
## Greg & Co. ICT Hub (`greg-cyber-training-simulator`)

### 1. Navigation & Role Governance
Access the LMS from the dedicated **`Cybersecurity LMS`** main menu. Super Administrators and Training Administrators have access to all 16 submenu items including **Course Administration**, **Learning Pathways**, **Training Resources**, **Attendance**, **Gradebook & Analytics**, **Competency Tracker**, and **Certificates**.

### 2. Course Lifecycle, Versioning & Cohort Enrolment
1. Open **`Cybersecurity LMS -> Course Administration`**.
2. Create Course Categories and Courses in `draft`, `published`, or `archived` state.
3. Click **Publish / New Version** whenever updating a published course — an immutable snapshot is saved to `lms_course_versions` and all historical trainee grades (`course_version_snapshot`) are preserved automatically.
4. Use **Duplicate** to clone a course's modules and lessons into a new draft safely.
5. Assign courses to **Cohorts** or enrol individual trainees; in-app notifications are sent automatically (with optional mail delivery when enabled in System Settings; fully resilient offline).

### 3. Configuring Learning Pathways & Certificates
- Open **`Learning Pathways`** to configure sequential or flexible tracks combining courses, practical labs, CyberChef exercises, assignments, and quizzes across all 9 institutional tracks.
- Open **`Certificates`** to issue, print, verify (`/verify-certificate/{token}`), revoke, or replace certificates with full append-only audit history. Certificates explicitly display non-accreditation notices unless explicitly authorized in institutional settings.

### 4. Reports, Security & Offline LAN Operation
- Review all 11 institutional analytics (enrolments, completions, attendance rate, grade distribution, instructor workload, learners needing support) inside **`Gradebook`**.
- All uploaded resources and assignment submissions are stored strictly in private local storage (`storage/app/private/lms/`) and delivered through authenticated, role-authorized routes with zero external CDN dependencies.
