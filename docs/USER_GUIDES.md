# User Guides (Administrator, Instructor & Trainee)
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR — Greg & Co. ICT Hub

---

## 1. Administrator Guide (Super Administrator & Training Administrator)
- **User & Role Management (`/admin/users`)**: Create accounts for all four roles, filter by status (`Pending Approval`, `Active`, `Suspended`), approve newly self-registered trainees with one click, edit roles/passwords, or deactivate accounts.
- **Courses, Cohorts & Labs (`/admin/curriculum`)**: Create courses, spin up new cohorts with assigned instructors and custom competency thresholds (default `75%`), enrol trainees into cohorts, assign laboratories to cohorts, and adjust lab time limits, maximum marks, or publication status.
- **System Settings & Audit Logs (`/admin/settings`)**: Update institutional name, default competency threshold, and inspect the immutable security audit trail (`activity_audit_logs`) recording every login, registration, lab submission, and instructor override.
- **Reports & Examination Broadsheets (`/reports`)**: Review cohort competency rates, download full CSV assessment exports, and print/download official DomPDF Examination Broadsheets per cohort.

---

## 2. Instructor / Assessor Guide
- **Assessment Queue (`/instructor/assessments`)**: Filter trainee sessions by Cohort, Laboratory, or Status (`In Progress`, `Submitted`, `Under Review`, `Competent`, `Not Yet Competent`).
- **Session Inspection (`/instructor/sessions/{id}`)**: Review each trainee's exact topology state, executed CLI commands, captured evidence records, submitted worksheet responses, and 100-mark rubric breakdown (`20` Components + `30` Procedure + `25` Evidence + `15` Worksheet + `10` Recommendations).
- **Feedback & Justified Score Override**: Record written practical feedback. If a manual override is needed, enable **Apply Instructor Score Override**, enter the adjusted score (`0–100`), and provide a **mandatory recorded justification** (automatically written to `assessment_results` and `activity_audit_logs`).
- **Printable Broadsheets & PDF Reports**: Export any individual trainee session report as PDF or open the cohort broadsheet for examination board review.

---

## 3. Trainee Practical Guide
1. **Sign In or Self-Register**: New trainees register via **Trainee Registration**; once approved by an Administrator, sign in to access your CyberLab Operations Deck.
2. **Launch a Laboratory (`/labs`)**: Choose your assigned lab and learning mode:
   - **Guided Practice**: Step-by-step instructions + contextual hints + live validation feedback.
   - **Independent Practice**: Reduced walkthrough + optional hints + self-directed evidence gathering.
   - **Competency Assessment**: Timed practical exam with hints disabled and official 100-mark grading.
3. **5-Zone Workspace Workflow**:
   - **Left Component Library**: Search and drag virtual devices/artifacts onto the canvas (or click `+`). Choose your cable type (`Ethernet`, `Trunk`, `WAN`, `Wireless`, `USB`).
   - **Central Canvas**: Drag between cyan node handles to cable devices; **double-click** any device to edit IPv4 address, subnet mask, gateway, VLAN, and status. Use **Undo/Redo**, **Save**, and **Snapshot Topology**.
   - **Bottom 14-Tab Tool Dock**: Execute safe educational commands in the **Kali Terminal** (`help`, `ip addr`, `ping`, `nmap`, `dig`, `whois`, `ufw status`, `ls`, `cat`, `sha256sum`), or use Nmap, Wireshark, DNS/WHOIS, Email Header Analyzer, URL Inspector, Password Audit, Hash Generator, File Manager, Auth Simulator, Firewall Console, Event Logs, and SIEM Dashboard.
   - **Drag-and-Drop Evidence**: Click **Capture Evidence** in any tool; drag the resulting green evidence chip straight into the **Right Worksheet** Evidence Drop Zone.
   - **Submit & Export**: Complete all observation tables, matching/classification/MCQ blocks, and recommendations, click **Submit Lab**, review your 100-mark verdict, and download your PDF report.
