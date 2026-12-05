# Invigilator & Live Monitor Manual — Greg & Co. CyberLab Examination Centre

**Audience:** Examination Invigilators, Instructors & Centre Coordinators  
**Menu Entry:** Top Bar → `Examination Centre → Live Examination Monitor`

## 1. Real-Time Sitting Monitoring
1. Select the active examination from the dropdown in **Live Examination Monitor** (`/exams/monitor`).
2. Monitor top-line KPIs: **Registered Candidates**, **In Progress**, **Live Connected**, **Submitted**, and **Logged Incidents**.
3. Each candidate row shows live heartbeat connectivity (`Connected` / `Offline`), server-authoritative remaining time, connection drop counts, and focus-event review indicators.

## 2. Responsible Integrity Policy
- Window focus indicators are strictly **review indicators** to assist human invigilators — never automatic proof of misconduct.
- The Examination Centre intentionally avoids invasive webcam recording, biometric surveillance, or false claims of browser-only tamper-proof lockdown.
- Duplicate concurrent sessions are detected server-side and logged in `exam_audit_events`.

## 3. Handling Connection Interruptions & Audited Time Extensions
1. If a candidate experiences a LAN/power interruption or workstation fault, their responses are preserved via server-side autosave and deterministic question order is restored upon reconnection.
2. Click **Log Incident / Extend** next to the candidate's row.
3. Choose the incident category (`connection_drop`, `workstation_fault`, `focus_review`, `conduct_advisory`), describe the observation and resolution action, and enter authorized **Audited Extra Minutes** (0–90) if warranted.
4. Submitting the incident extends `server_expires_at` immediately and writes an immutable entry to both `exam_incidents` and `exam_audit_events`.
