<greg-cyberlab-project-rules>
# GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR — PERMANENT PROJECT INSTRUCTIONS

**Institution:** Greg & Co. ICT Hub  
**Authoritative Codebase:** `c:\laragon\www\greg-cyberlab-simulator` (Live: `https://cyberlab.gregicthub.com/`)  
**Antigravity Instruction Mechanism Verified:** Root `AGENTS.md` (walked hierarchically up to Git root, loaded automatically on every turn; modular `.agents/rules/*.md` and `.agents/skills/<name>/SKILL.md` are also supported by the installed Antigravity Customization System).

---

## 1. Progressive Enhancement & Non-Destructive Development Rules

1. **Never Recreate From Scratch:** Progressively enhance the existing v2.0 platform. Do not duplicate existing functionality or replace working components unnecessarily.
2. **Additive, Backward-Compatible Database Migrations Only:** Never run `migrate:fresh`, `migrate:refresh`, `migrate:reset`, or `db:wipe` on production, and never drop or truncate existing trainee records, lab sessions, worksheet responses, evidence records, examination results, course records, or audit logs.
3. **Zero Placeholder UI:** Do not introduce placeholder pages, stub routes, fake static data where live persistence is expected, or non-functional buttons.
4. **Mandatory 12-Step Module Workflow (for every feature/lab prompt):**
   1. Inspect the relevant existing implementation and `docs/`.
   2. Identify reusable components, models, and services.
   3. Prepare a module-specific implementation plan.
   4. Implement additive backend functionality (migrations, models, services, controllers, routes).
   5. Implement frontend functionality (Inertia React + TypeScript + Tailwind dark workstation UI).
   6. Integrate with the existing database and authentication system.
   7. Implement and enforce 4-role RBAC permissions (`super_admin`, `training_admin`, `instructor`, `trainee`).
   8. Integrate worksheets, evidence capture, and `AssessmentEngine` where applicable.
   9. Write and execute PHPUnit feature/unit tests (including RBAC & isolation tests).
   10. Fix all confirmed errors, run Laravel Pint, and compile offline Vite assets (`npm run build`).
   11. Run regression tests to verify existing modules remain 100% functional.
   12. Update persistent documentation in `docs/` (`DEVELOPMENT_PROGRESS.md`, `LAB_INVENTORY.md`, `DATABASE_SCHEMA.md`, `MODULE_INTEGRATION_MAP.md`, `TESTING_REPORT.md`, `KNOWN_ISSUES.md`, etc.).

---

## 2. Shared Application Architecture Invariants

Every module (50 Core Labs, Official Local CyberChef + 15 Exercises, LMS, CBT & Practical Exams, Virtual SOC, Challenges/CTF, Digital Evidence Portfolio, Competency Assessment, Certificates, Dashboards, Analytics) MUST share the existing platform spine:

- **Authentication & Accounts:** `users`, Laravel Breeze session auth, pending self-registration approval workflow.
- **Roles & Permissions:** `roles` (`super_admin`, `training_admin`, `instructor`, `trainee`) enforced via `EnsureRole` (`role:...` middleware).
- **Academic Entities:** `trainees`, `instructors`, `courses`, `cohorts`, `enrolments`, `cohort_laboratory_assignments`.
- **Simulation & Assessment Services:** `TopologyEngine`, `FirewallEngine`, `CommandInterpreter`, `ToolResponseEngine`, `AssessmentEngine` (100-mark rubric + justified instructor override), `evidence_records`.
- **Governance & Reporting:** `AuditService` (`activity_audit_logs` — append-only), `ReportController` (Chart.js, DomPDF, CSV), shared `NotificationService` (Phase 1+), and consistent dark cyber-workstation navigation in `AuthenticatedLayout.tsx`.
- **Offline LAN Compatibility:** Zero external CDN dependencies; all JS/CSS/fonts/icons and locally hosted CyberChef assets must run 100% offline on a local training-centre LAN.

---

## 3. Mandatory Cybersecurity Safety & Sandbox Isolation Rules

- **Zero Host OS Execution:** NEVER call `exec()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, `popen()`, or backticks from any simulator, tool, SOC, CTF, or CyberChef backend code.
- **Zero External Network Scanning or Live Requests:** NEVER probe, ping, scan, query DNS/WHOIS, or send HTTP requests to real external IPs, real internet domains, or production/LAN hosts.
- **Authorized Fictional Ranges Only:** Restrict all simulated targets strictly to RFC 5737 (`192.0.2.0/24`, `198.51.100.0/24`, `203.0.113.0/24`), RFC 1918 (`10.0.0.0/8`, `172.16.0.0/12`, `192.168.0.0/16`), APIPA (`169.254.0.0/16`), loopback (`127.0.0.0/8`), and RFC 2606 / reserved domains (`.example`, `.test`, `.invalid`, `.local`, `localhost`).
- **Harmless Training Datasets Only:** Never store, serve, or execute real malware, live exploits, or real sensitive operational data.
- **Strict Trainee Session Isolation:** Every trainee session, exam attempt, SOC case, and portfolio item must be server-side authorized to its owner (`403` on cross-trainee access, `422` on post-submission mutation).

---

## 4. Persistent Documentation & Environment Guardrails

- **Authoritative Documentation Directory (`docs/`):** Always consult and update these 10 persistent documents after each completed phase:
  - `docs/PROJECT_ARCHITECTURE.md`
  - `docs/MASTER_DEVELOPMENT_PLAN.md`
  - `docs/DEVELOPMENT_PROGRESS.md`
  - `docs/LAB_INVENTORY.md`
  - `docs/DATABASE_SCHEMA.md`
  - `docs/MODULE_INTEGRATION_MAP.md`
  - `docs/TESTING_REPORT.md`
  - `docs/SECURITY_REQUIREMENTS.md`
  - `docs/KNOWN_ISSUES.md`
  - `docs/DEPLOYMENT_GUIDE.md`
- **Windows PHP 8.5 CLI Note:** Prefix Composer/PHPUnit commands in Windows PowerShell with `$env:USE_ZEND_ALLOC="0";`.
- **Hostinger Shared Hosting Note:** PHP `exec()` is disabled on Hostinger; use shell `ln -sfn` instead of `php artisan storage:link`, and commit compiled `public/build/` assets before pushing.
- **npm Peer Dependency Note:** Until `@vitejs/plugin-react` is aligned with Vite 8 (`KI-007`), use `npm install --legacy-peer-deps` when modifying JS packages.
</greg-cyberlab-project-rules>

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Follow existing application Enum naming conventions.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v2

- Use all Inertia features from v1 and v2. Check the documentation before making changes to ensure the correct approach.
- New features: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
