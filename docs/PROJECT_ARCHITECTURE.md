# Project Architecture
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Codebase Path:** `c:\laragon\www\greg-cyberlab-simulator`  
**Live Production URL:** `https://cyberlab.gregicthub.com/`  
**Baseline Release:** v2.0 (Git checkpoint tag: `checkpoint/v2.0-pre-expansion-audit`, commit `d97f285`)  
**Last Updated:** 2026-12-04

---

## 1. Architectural Vision

The **Greg & Co. Cybersecurity Practical Training Simulator** is a self-contained, web-based practical training, simulation, examination, and competency assessment platform built on a **Laravel + Inertia.js + React + TypeScript** monolithic SPA architecture. It is designed to operate identically in:

1. **Local Windows Laragon development & offline training-centre LANs** (zero external internet or CDN dependency).
2. **Linux Apache shared/VPS production hosting** (currently deployed on Hostinger at `https://cyberlab.gregicthub.com/`).

All progressive expansion modules (50 core laboratories, 15 CyberChef labs + official local CyberChef build, LMS, CBT & Practical Examination Engine, Virtual SOC, CTF & Challenges, Digital Evidence Portfolio, Competency Certificates, Role Dashboards, and Analytics) plug directly into this shared core without duplicating authentication, user records, cohorts, assessment services, or audit trails.

---

## 2. Verified Technology Stack

### Backend
| Layer | Package / Runtime | Installed Version | Purpose |
| :--- | :--- | :--- | :--- |
| Runtime | PHP (Local / Hostinger) | `8.5.6` / `8.4.28` | Server-side execution |
| Framework | `laravel/framework` | `13.35.0` | Routing, ORM, RBAC, validation, migrations |
| SPA Bridge | `inertiajs/inertia-laravel` | `2.0.28` | Server-driven React SPA props & shared auth state |
| Auth & API | `laravel/breeze`, `laravel/sanctum` | `2.4.2` / `4.3.3` | Session auth, CSRF protection, registration/login |
| Route Helper | `tightenco/ziggy` | `2.6.5` | Named Laravel routes inside TypeScript/React |
| PDF Engine | `barryvdh/laravel-dompdf` | `3.1.2` | Session reports, institutional broadsheets, future certificates |
| Database | MySQL 8 (Production/Laragon) / SQLite (Local dev & PHPUnit `:memory:`) | — | Relational persistence (26 core tables + Laravel framework tables) |
| Testing & Lint | `phpunit/phpunit`, `laravel/pint` | `12.5.38` / `1.32.1` | Feature/unit regression tests & code formatting |

### Frontend
| Layer | Package | Installed Version | Purpose |
| :--- | :--- | :--- | :--- |
| UI Library | `react`, `react-dom`, `typescript` | `18.2.0` / `5.0.2` | Strongly typed React components |
| Build Tool | `vite`, `laravel-vite-plugin` | `8.0.0` / `3.1` | Offline asset bundling into `public/build/` |
| Styling | `tailwindcss`, `@headlessui/react`, `lucide-react` | `3.2.1` / `2.0.0` / `1.55.0` | Dark cyber-workstation design system |
| Topology Canvas | `@xyflow/react` | `12.12.0` | Interactive virtual network canvas, cables, zoom/pan, traffic animation |
| Drag & Drop | `@dnd-kit/core`, `@dnd-kit/sortable`, `@dnd-kit/utilities` | `6.3.1` / `10.0.0` / `3.2.2` | Component palette drag-drop & Evidence Card -> Worksheet drop zones |
| Simulated Terminal | `@xterm/xterm`, `@xterm/addon-fit` | `6.0.0` / `0.11.0` | Interactive browser terminal emulator backed by allow-listed PHP interpreter |
| Analytics | `chart.js`, `react-chartjs-2` | `4.6.2` / `6.0.0` | Assessment analytics, competency charts, future CBT/SOC/LMS telemetry |

---

## 3. High-Level System Architecture

```mermaid
flowchart TB
    subgraph Client["Browser Client (Offline-Capable SPA — React 18 + TS + Tailwind)"]
        AuthUI["Auth & Self-Registration UI"]
        DashUI["Role Dashboards & Reports (Chart.js)"]
        SimUI["5-Zone Simulator Workspace (React Flow + dnd-kit + xterm.js)"]
        FutureUI["Future Expansion UIs (LMS, CBT Exam, CyberChef, Virtual SOC, CTF, Portfolio)"]
    end

    subgraph WebLayer["Laravel 13 HTTP & Inertia Layer (51 Active Routes)"]
        RBAC["Middleware: auth + EnsureRole (4 Roles) + throttle:120,1"]
        Inertia["HandleInertiaRequests (auth, appConfig, flash)"]
        Controllers["Active Controllers: Dashboard, Simulator, Instructor, Report, Admin, Profile, Auth"]
    end

    subgraph SimulationCore["Deterministic Simulation & Assessment Engines (app/Services/)"]
        Topo["TopologyEngine (BFS Reachability, Subnet, RFC 5737/1918/2606 Guardrails)"]
        FW["FirewallEngine (Priority Stateful Rule Evaluator)"]
        CLI["CommandInterpreter (Allow-Listed Educational CLI — Zero OS exec)"]
        Tools["ToolResponseEngine (14 Bottom-Dock Utilities)"]
        Assess["AssessmentEngine (100-Mark 5-Category Rubric + Justified Override)"]
        Audit["AuditService (Immutable Activity Audit Logging)"]
    end

    subgraph Persistence["Relational Persistence & Exports"]
        DB["MySQL / SQLite (26 Domain Tables + 3 Laravel System Tables)"]
        PDF["DomPDF Views (broadsheet.blade.php, session-report.blade.php)"]
        CSV["Streamed CSV Exporters"]
    end

    Client <-->|"Inertia / JSON / CSRF"| RBAC
    RBAC --> Inertia --> Controllers
    Controllers --> SimulationCore
    SimulationCore --> DB
    Controllers --> PDF
    Controllers --> CSV
```

---

## 4. Directory & Codebase Structure (Audited)

### Active Application Directories
- `app/Enums/` — `RoleSlug`, `LearningMode`, `AssessmentCategory`, `AssessmentStatus`.
- `app/Http/Controllers/` — Active v2.0+ controllers: `DashboardController`, `SimulatorController`, `CyberChefLabController`, `InstructorController`, `ReportController`, `AdminController`, `ProfileController`, and `Auth/*` (9 Breeze controllers).
  > **Audit Note:** 15 orphaned v1 controllers remain in `app/Http/Controllers/` (not wired to `routes/web.php`). See [KNOWN_ISSUES.md](file:///c:/laragon/www/greg-cyberlab-simulator/docs/KNOWN_ISSUES.md) (`KI-001`) before creating controllers for LMS, CBT Exams, or Certificates.
- `app/Http/Middleware/` — `EnsureRole` (alias `role:...`, enforces active account status + role slug membership) and `HandleInertiaRequests` (shares `auth.user`, `appConfig`, `flash`).
- `app/Models/` — 28 Eloquent domain models mapping 1-to-1 to the relational schema (including `CyberChefExercise` and `CyberChefRecipeVersion`).
- `app/Services/` — `AuditService`, `app/Services/Simulation/` (`TopologyEngine`, `FirewallEngine`, `CommandInterpreter`, `ToolResponseEngine`, `AssessmentEngine`), and `app/Services/CyberChef/` (`CyberChefEngine`, `CyberChefAssessmentService`, `CyberChefSampleGenerator`).
- `database/migrations/` — 3 Laravel base migrations (`users`, `cache`, `jobs`) + 5 additive domain migrations creating all 28 relational tables.
- `database/seeders/` — `DatabaseSeeder`, `RoleAndUserSeeder`, `LabComponentSeeder` (21 components), `LaboratoryCurriculumSeeder` (`LAB-01`..`LAB-06`), and `CyberChefCurriculumSeeder` (`CC-01`..`CC-15`, modularized across `database/seeders/CyberChef/`).
- `resources/js/Pages/CyberChef/` — `Index.tsx` (15-exercise catalog + Staff Rubric & Reference modal) and `Workspace.tsx` (4-pane `@dnd-kit` Operations, Recipe, Input/Output/Versions & Worksheet workbench).
- `resources/js/Components/Simulator/` — `ComponentLibraryPanel.tsx`, `CyberNode.tsx`, `NodePropertiesModal.tsx`, `KaliTerminal.tsx`, `BottomToolDock.tsx` (14 tools), `WorksheetPanel.tsx`.
- `resources/js/Pages/` — `Welcome.tsx`, `Dashboard.tsx`, `Labs/Index.tsx`, `Simulator/Workspace.tsx`, `Admin/{Users,Curriculum,Settings}.tsx`, `Instructor/{Assessments,ReviewSession}.tsx`, `Reports/{Index,Broadsheet}.tsx`, `Auth/*`, `Profile/*`.
- `resources/views/pdf/` — `broadsheet.blade.php`, `session-report.blade.php`.

---

## 5. Five-Zone Desktop Simulator Workspace Architecture

The shared workspace (`resources/js/Pages/Simulator/Workspace.tsx`) is designed as a reusable desktop-oriented workbench capable of hosting all 50 core practical laboratories plus future CyberChef and Virtual SOC scenarios:

1. **Top Navigation Bar:** Institution branding, lab code/title, active trainee & learning mode badge (`guided`, `independent`, `assessment`), live countdown/elapsed session timer, real-time progress bar, Save State, Snapshot Topology, Reset Workspace, Help, and Submit Lab controls.
2. **Left Component Library (`ComponentLibraryPanel.tsx`):** Searchable, categorized catalog of 21 draggable virtual components (`Endpoints & Servers`, `Networking & Perimeter`, `Security Artifacts & Identity`).
3. **Central Interactive Topology Canvas (`Workspace.tsx` + `CyberNode.tsx` + `NodePropertiesModal.tsx`):** Powered by `@xyflow/react` with drag-and-drop deployment, cable connections, double-click device configuration (IPv4, subnet mask, gateway, status, services), live traffic animation, zoom/pan/minimap, undo/redo history, layout persistence, and topology snapshots.
4. **Right Practical Worksheet Panel (`WorksheetPanel.tsx`):** Scenario brief, learning objectives, guided steps, progressive hints (disabled in `assessment` mode), editable observation tables, MCQ/dropdown/checkboxes, matching/classification, text responses, `@dnd-kit` + native HTML5 **Evidence Drop Zones**, findings/recommendations, auto-score breakdown, and instructor feedback.
5. **Bottom 14-Tab Simulated Tool Dock (`BottomToolDock.tsx` + `KaliTerminal.tsx`):**
   - `kali_terminal` (`xterm.js`), `nmap`, `wireshark`, `dns_lookup`, `whois_lookup`, `email_header_analyzer`, `url_inspector`, `password_analyzer`, `hash_generator`, `file_manager`, `auth_simulator`, `firewall_console`, `event_log_viewer`, `siem_dashboard`.
   - Every tool emits structured **Draggable Evidence Chips** (`evidence_records`) that trainees drag directly into worksheet evidence slots.

---

## 6. Role-Based Access Control (RBAC) & Authentication

| Role Slug | Display Name | Scope |
| :--- | :--- | :--- |
| `super_admin` | Super Administrator | Full governance, system settings, Super Admin account creation, backups, audit logs, all modules |
| `training_admin` | Training Administrator | User approval/management (non-Super Admin), courses, cohorts, enrolments, lab assignments, reports & broadsheets |
| `instructor` | Instructor / Assessor | Session inspection, worksheet review, feedback, justified score overrides, reports & exports |
| `trainee` | Trainee | Assigned labs, isolated simulator workspaces, worksheet submission, own session PDFs & authorized results |

- **Self-Registration Lifecycle:** Public `/register` creates a `trainee` account with `status = 'pending'`. `EnsureRole` and `AuthenticatedSessionController` prevent login until an administrator approves the account (`status = 'active'`).
- **Session Isolation:** `SimulatorController::authorizeSessionAccess()` restricts every workspace read/write endpoint so trainees can never access another trainee's `lab_sessions` record (`HTTP 403`) and cannot edit submitted sessions (`HTTP 422`).

---

## 7. Antigravity Project Instruction Mechanisms (Verified)

Verified against the installed Antigravity Customization System (`agy-customizations/SKILL.md`):

| Mechanism | Supported Path(s) | Behavior |
| :--- | :--- | :--- |
| **Root Hierarchical Rules** | `AGENTS.md` and `GEMINI.md` (walked from CWD up to Git root) | Automatically loaded on every turn; highest project precedence. |
| **Modular Workspace Rules** | `.agents/rules/*.md` and `.agents/rules.json` (also `.agent/`, `_agents/`, `_agent/`) | Supports `always_on` and `trigger: model_decision` rules with automatic path deduplication. |
| **Project Skills** | `.agents/skills/<name>/SKILL.md` and `.agents/skills.json` | Progressive-disclosure domain instructions loaded on demand. |
| **MCP & Hooks** | `.mcp.json`, `hooks.json`, `plugins/<name>/plugin.json` | Project-level tool servers (Laravel Boost active) and lifecycle hooks. |

**Decision:** Root-level [AGENTS.md](file:///c:/laragon/www/greg-cyberlab-simulator/AGENTS.md) is the authoritative permanent instruction file for this repository (combining Laravel Boost guidelines with permanent Greg & Co. simulator architecture, progressive development, and cybersecurity safety rules).
