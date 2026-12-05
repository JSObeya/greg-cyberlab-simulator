# Application Security Review (OWASP ASVS v4.0.3 Reference)
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Review Date:** 2026-12-05  
**Scope:** Full Expanded Platform (Core Simulator, CyberChef Lab, Cybersecurity LMS, Examination Centre, Virtual SOC, CTF Challenges, Digital Evidence Portfolio, Role Dashboards & Analytics)  
**Automated Verification Suite:** `tests/Feature/SecurityAndAsvsVerificationTest.php` (**4/4 tests, 506 assertions passing**) + Full Suite (**86/86 tests, 1,892 assertions passing**)

> **Assurance Disclaimer:** This review documents controls verified through static inspection, configuration audit, and automated PHPUnit verification on 2026-12-05. It does not constitute third-party certification, nor does it declare the platform unconditionally invulnerable. Open items requiring production-environment or future-phase action are listed explicitly in Section 8 and `docs/KNOWN_ISSUES.md`.

---

## 1. Authentication & Session Management (ASVS V2 / V3)
| Control | Status | Verification Evidence |
| :--- | :---: | :--- |
| Password Hashing (`BCRYPT_ROUNDS=12`) | **Verified** | Laravel `Hash::make` / `Hash::check`; verified no plaintext passwords in DB (`SecurityAndAsvsVerificationTest`). |
| Account Lockout / Rate Limiting | **Verified** | `LoginRequest::ensureIsNotRateLimited()` locks after 5 failed attempts per `email|ip` and logs `auth.login_failed` to `activity_audit_logs`. |
| Pending Self-Registration Gate | **Verified** | Inactive/pending accounts are blocked on login (`auth.login_blocked_inactive`) until administrator approval. |
| Session Rotation & Logout Invalidation | **Verified** | Verified session ID changes on login and guest state restored on `POST /logout`. |
| Secure Cookie & Session Encryption | **Remediated & Verified** | Hardened `config/session.php`, `.env`, and `.env.example` (`SESSION_ENCRYPT=true`, `SESSION_HTTP_ONLY=true`, `SESSION_SAME_SITE=lax`, `SESSION_SECURE_COOKIE` defaults `true` in `production`, JSON serialization). |
| Default Credential Removal in Production | **Remediated & Verified** | Hardened `RoleAndUserSeeder.php` to skip seeding demo accounts when `APP_ENV=production` unless explicitly opted in via `ALLOW_DEMO_SEED_IN_PRODUCTION=true`. |
| Multi-Factor Authentication (TOTP/2FA) | **Open Gap (KI-009)** | Currently not enforced on platform accounts (simulated MFA exists inside `LAB-40` only). Recommended for privileged `super_admin` / `training_admin` accounts before internet-exposed production use. |

---

## 2. Authorization & Multi-Tenant Isolation (ASVS V4)
- **Server-Side RBAC:** Enforced via `EnsureRole` middleware (`role:super_admin,training_admin,instructor,trainee`) on every route group in `routes/web.php`.
- **Verified Authorization Matrix:** `SecurityAndAsvsVerificationTest::test_asvs_comprehensive_authorization_matrix_for_trainee_role` verified `HTTP 403 Forbidden` for trainee access across 15 staff-only endpoints (`admin.*`, `instructor.assessments`, `reports.index`, `lms.admin.courses`, `exams.questions/builder/monitor/grading/broadsheets`, `ctf.admin.index`, `portfolio.review.index`, `dashboard.invigilator`, `dashboard.assessor`).
- **Cross-Trainee & Cross-Cohort Isolation:** Every trainee-owned record (`LabSession`, `ExamAttempt`, `SocSession`, `SocAlert`, `PortfolioEvidenceRecord`, `PortfolioCollection`, `LmsAssignmentSubmission`, `AnalyticsController`) enforces server-side owner checks returning `403` on cross-trainee access.

---

## 3. Input Validation, Output Encoding & Injection Defense (ASVS V5)
- **SQL Injection:** Static scan confirmed **zero** `DB::raw`, `whereRaw`, or `selectRaw` calls across `app/`; all queries use Eloquent / parameterized bindings.
- **XSS & Rich-Text Sanitization:** React JSX escapes all dynamic strings by default; LMS HTML/lesson content passes through `LmsContentSanitizer`; Portfolio text passes through `PortfolioSanitizerService::sanitizeText()`. Only deterministic server-generated QR SVGs (`<svg><rect .../></svg>` with zero user input) use `dangerouslySetInnerHTML`.
- **CSV Formula Injection:** `ExamCsvImportService::neutralizeSpreadsheetFormula()` prefixes leading `=`, `+`, `-`, `@`, `\t`, `\r` characters across Exam imports/exports, Broadsheets, and Analytics CSV exports.
- **File Uploads & Downloads:** Private disk storage with `X-Content-Type-Options: nosniff`, sanitized basenames, and allow-listed keys (preventing path traversal).

---

## 4. Simulation Sandbox Isolation (ASVS V1 / V12)
- **Zero Host OS Execution:** Automated regex audit across all PHP files in `app/Services/` and `app/Http/Controllers/` confirmed **zero** occurrences of `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`, `eval()`, or `unserialize()`.
- **External Network & Shell Injection Blocks:** Verified `nmap 8.8.8.8`, `ping 1.1.1.1`, `dig google.com`, `ping 192.0.2.10; cat /etc/passwd`, and `ip addr | whoami` all return non-zero blocked exit codes.
- **CyberChef Restrictions:** Deterministic pure-PHP `CyberChefEngine::execute()` only supports allow-listed local data transformations; network operations (`http_request`, etc.) are rejected cleanly.
- **Virtual SOC Isolation:** `soc_organizations.production_connector_disabled = true` enforced on creation and update; all containment actions mutate only the trainee's isolated `soc_sessions.asset_states_json`.

---

## 5. Examination & CTF Integrity Security
- **Answer-Key & Flag Protection:** `ExamDeliveryController::takeAttempt` strips explanations and correct mappings; `CtfChallenge` marks `['flag_hash', 'flag_encrypted']` as `$hidden` and `CtfChallengeService` omits locked hint text from trainee responses (`CybersecurityChallengesTest` confirmed zero raw flag/hash/locked-hint strings in HTTP bodies).
- **Timing & Submission Controls:** Server-side `server_expires_at` enforced (`422` on late autosave); idempotent autosave & duplicate submission blocking (`422`); immutable `exam_versions` snapshots; isolated exam-only practical lab sessions blocking ordinary practice sessions.

---

## 6. Data Protection, Headers & Offline Verification (ASVS V8 / V9 / V14)
- **HTTP Security Headers:** Implemented `SecurityHeadersMiddleware` on all web routes (`X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, offline-safe `Content-Security-Policy`, and conditional HTTPS `Strict-Transport-Security`).
- **Portfolio Secret/PII Redaction:** `PortfolioSanitizerService` automatically redacts PEM private keys, AWS/API/Bearer tokens, password assignments, SSNs, and non-RFC-2606 real email addresses prior to storage and export.
- **Frontend Bundle Audit:** Verified `public/build/assets/*.js` contains zero `SuperAdmin2026!` credentials and zero external CDN URLs (`fonts.googleapis.com`, `cdn.jsdelivr.net`, `unpkg.com`).
- **Offline Operation:** 100% of core application workflows, local CyberChef, Chart.js, React Flow, and DomPDF run offline without internet access. Optional external dependencies are strictly limited to SMTP email delivery when `MAIL_MAILER=smtp` is explicitly configured (defaults to `MAIL_MAILER=log` for offline LAN).

---

## 7. Open Security Recommendations Before Internet-Facing Production
1. Enable optional TOTP MFA (`KI-009`) for `super_admin` and `training_admin` accounts.
2. Enforce TLS 1.2/1.3 termination at Nginx/Apache/Hostinger reverse proxy with `SESSION_SECURE_COOKIE=true` and `APP_DEBUG=false`.
3. Provision dedicated production administrator credentials via secure onboarding rather than `RoleAndUserSeeder`.
4. Migrate production session/cache/queue drivers from SQLite to MySQL 8 + Redis for high-concurrency examination sittings.
