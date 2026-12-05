# Cybersecurity & Platform Security Requirements
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Classification:** Mandatory Non-Negotiable Engineering Guardrails  
**Last Updated:** 2026-12-04

---

## 1. Safe Simulation Sandbox Mandate

All practical cybersecurity laboratories (50 core labs, 15 CyberChef labs, Virtual SOC, CTF challenges, and practical exams) MUST operate exclusively inside authorized, deterministic, application-level simulations:

| Guardrail | Mandatory Requirement | Current Enforcement |
| :--- | :--- | :--- |
| **Zero Host OS Execution** | NEVER invoke `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`, or backticks from any simulator, tool, SOC, CTF, or CyberChef backend endpoint. | Enforced in `CommandInterpreter` & `ToolResponseEngine` (pure PHP allow-list). |
| **Zero External Network Scanning / Requests** | NEVER perform outbound sockets, pings, Nmap scans, DNS queries, WHOIS lookups, or HTTP fetches against real internet hosts or the LAN infrastructure. | Enforced via `TopologyEngine::isSafeSimulationIp()` and `isSafeSimulationDomain()`. |
| **Authorized Fictional IP Ranges Only** | All simulated targets MUST use RFC 5737 documentation subnets (`192.0.2.0/24`, `198.51.100.0/24`, `203.0.113.0/24`), RFC 1918 private training ranges (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), APIPA (`169.254.0.0/16`), or loopback (`127.0.0.0/8`). | Enforced in `TopologyEngine` & tested in `CyberLabSimulatorTest`. |
| **Authorized Fictional Domains Only** | All simulated domains MUST use RFC 2606 / reserved suffixes (`.example`, `.test`, `.invalid`, `.local`, `localhost`). | Enforced in `TopologyEngine` & tested in `CyberLabSimulatorTest`. |
| **Harmless Training Artifacts Only** | Never store, serve, or execute real malware, live exploit payloads, real credential dumps, or sensitive operational documents. All JPEGs, PCAP JSONs, emails, logs, and CyberChef inputs must be synthetic and harmless. | Enforced across `LaboratoryCurriculumSeeder` and future artifact seeders. |
| **Shell Metacharacter Rejection** | Simulated CLI inputs containing `;`, `&`, `|`, `` ` ``, `$`, `<`, or `>` MUST be rejected immediately with exit code `126` and logged. | Enforced in `CommandInterpreter::execute()`. |

---

## 2. Session & Multi-Trainee Isolation

1. **Per-Trainee State Ownership:** Every lab session (`lab_sessions`), exam attempt (`exam_attempts`), SOC incident (`soc_incidents`), CTF submission (`ctf_submissions`), and portfolio item MUST bind strictly to the authenticated `trainee_id`.
2. **Server-Side Authorization:** Every controller read/write route MUST verify ownership or authorized staff role on the server (`abort(403)` on cross-trainee access). Never rely on frontend hiding alone.
3. **Post-Submission Locking:** Submitted lab sessions (`status !== 'in_progress'`) and finalized exam attempts MUST reject state mutations (`HTTP 422`).
4. **Concurrent LAN Isolation:** 30–100 trainees on the same LAN running the same lab simultaneously must modify only their own `workspace_states`, `command_history`, `evidence_records`, and `trainee_worksheet_responses` rows.

---

## 3. Authentication, Authorization & Governance Controls

- **Strict 4-Role RBAC:** Every authenticated route group MUST declare `role:...` via `EnsureRole`.
- **Approval Gate:** Self-registered accounts start as `status = 'pending'` and cannot authenticate until approved by a `super_admin` or `training_admin`.
- **Privilege Escalation Prevention:** Only `super_admin` may create, edit, promote to, or delete `super_admin` accounts.
- **Instructor Cohort Scoping (Phase 1 Remediation):** Instructors should only inspect/grade sessions, exams, and SOC cases belonging to their assigned cohorts (unless granted explicit multi-cohort access).
- **Rate Limiting:**
  - Auth endpoints: standard Laravel Breeze login/password throttling.
  - Simulator execution/save endpoints: `throttle:120,1`.
  - Future CTF flag submission & Certificate public verification endpoints: strict throttling (`throttle:20,1` and `throttle:30,1`) to prevent brute-force guessing.
- **CSRF & XSS Protection:** All state-changing web routes require Laravel CSRF tokens; React/Blade views must never render unsanitized trainee HTML (`dangerouslySetInnerHTML` prohibited on user-supplied text).

---

## 4. Official Local CyberChef Security Controls (Phase 2)

- Host the official upstream GCHQ CyberChef static bundle locally under `public/tools/cyberchef/` with **zero external CDN links** and **zero outbound telemetry**.
- Render CyberChef inside an isolated `<iframe>` on the same origin with strict `Content-Security-Policy` headers (`default-src 'self' 'unsafe-inline' 'unsafe-eval' blob: data:; connect-src 'none';`) so CyberChef's WebAssembly/JS baking runs 100% client-side with zero outbound network calls.
- Validate all downloadable training files (`cyberchef_artifacts`) against an explicit allow-list and verify SHA-256 checksums.

---

## 5. Immutable Audit Trail & Secrets Hygiene

- All privileged actions (user creation/approval/deletion, role changes, score overrides, lab submissions, exam imports, certificate issuance/revocation, system setting changes) MUST call `AuditService::record(...)`.
- `activity_audit_logs` is append-only; no UI or controller may update or delete audit entries.
- `.env`, database dumps (`storage/backups/`), and SSH credentials MUST never be committed to Git. Production must enforce `APP_ENV=production`, `APP_DEBUG=false`, HTTPS, and strong unique passwords (replacing all seeded `*.test` development accounts before live institutional onboarding).
