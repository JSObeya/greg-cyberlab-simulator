# Official GCHQ CyberChef Integration Architecture & Operations Guide
## GREG & CO. CYBERSECURITY PRACTICAL TRAINING SIMULATOR
**Institution:** Greg & Co. ICT Hub  
**Authoritative Codebase:** `c:\laragon\www\greg-cyberlab-simulator`  
**Last Updated:** 2026-12-05

---

## 1. Upstream Release, Provenance & Licensing (Apache-2.0)

The **CyberChef Laboratory** module integrates the genuine, unmodified upstream production release of **GCHQ CyberChef** hosted locally for 100% offline classroom LAN and production delivery:

| Attribute | Verified Value |
| :--- | :--- |
| **Upstream Repository** | https://github.com/gchq/CyberChef |
| **Pinned Release Tag** | `v10.19.4` |
| **Upstream Archive** | `CyberChef_v10.19.4.zip` |
| **Verified SHA-256** | `3788b29ffb54f5784968fcf998286f0f75670be8a92e40eb683743ebaab97510` |
| **License** | Apache License, Version 2.0 (Crown Copyright 2016–2024) |
| **Local Hosting Path** | `public/tools/cyberchef/` (`/tools/cyberchef/index.html`) |
| **Preserved Legal Files** | `public/tools/cyberchef/LICENSE`, `ATTRIBUTION.md`, `VERSION.json`, and all upstream `*.LICENSE.txt` notices |

> **Important Attribution Rule:** Per Apache-2.0 Section 4(b), all upstream files (`CyberChef_v10.19.4.html`, `assets/*`, `modules/*`, `images/*`) are preserved verbatim alongside the full Apache-2.0 `LICENSE` and explicit local integration notices in `public/tools/cyberchef/ATTRIBUTION.md`.

---

## 2. Security Isolation & Data Protection Architecture

To enforce network isolation at the **browser engine and deployment layer** (not merely hiding UI elements):

1. **Apache Directory-Level CSP (`public/tools/cyberchef/.htaccess`) & Meta CSP (`index.html`):**
   - `Content-Security-Policy: default-src 'self' 'unsafe-inline' 'unsafe-eval' blob: data:; connect-src 'self' blob: data:; img-src 'self' data: blob:; font-src 'self' data:; worker-src 'self' blob:; object-src 'self' data:; frame-ancestors 'self'; base-uri 'self'; form-action 'self'`
   - `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: no-referrer`.
   - Zero requests to external hosts, public internet endpoints, or `gchq.github.io` can leave the browser.
2. **Hardened Runtime Sandbox Bridge (`public/tools/cyberchef/greg-bridge.js`):**
   - Wraps `window.fetch`, `XMLHttpRequest.prototype.open`, `window.WebSocket`, `window.EventSource`, and `navigator.sendBeacon` to reject any request outside `window.location.origin + '/tools/cyberchef/'` (or `blob:`/`data:`).
   - Permanently blocks network-enabled CyberChef operations (`HTTP Request`, `DNS over HTTPS`, `Show on Map`, `Resolve DNS`) both in the DOM operations catalog and when loading/pasting JSON recipes.
   - Wraps `history.replaceState` / `history.pushState` so GCHQ CyberChef never places sensitive inputs or assessment answers into URL hash/query strings.
   - Enforces file upload size limits (`max_file_size_kb`) and step limits (`max_recipe_steps`) from the active `CyberChefOperationPolicy`.
   - Implements strict same-origin validated `postMessage` messaging (`channel: 'GREG_CYBERCHEF_BRIDGE'`, `event.origin === window.location.origin && event.source === window.parent`).
3. **Server-Side Independent Verification (`CyberChefRecipeNormalizer` + `CyberChefAssessmentService`):**
   - Client-reported scores are never trusted.
   - Official GCHQ recipe JSON (`[{op: "From Base64", args: [...], disabled: false}]`) is normalized server-side, checked against `FORBIDDEN_NETWORK_OPS` (rejected with `422` if any network op appears), checked for sensitive secret patterns (private keys, live API tokens, SSNs) without logging raw sensitive strings, and independently re-executed via `CyberChefEngine` against deterministic expected outputs and instructor-configured `acceptable_alternative_recipes_json`.

---

## 3. Navigation Structure (13 Submenu Items)

The top navigation bar (`AuthenticatedLayout.tsx`) exposes a dedicated main menu named **`CyberChef Laboratory`** with 13 role-filtered submenu items:

1. **CyberChef Dashboard** (`/cyberchef/dashboard`)
2. **CyberChef Workspace** (`/cyberchef/workspace` — Free Practice with Official GCHQ CyberChef)
3. **Guided Practical Exercises** (`/cyberchef` — `CC-01` through `CC-15` + custom instructor exercises)
4. **Recipe Library** (`/cyberchef/recipes`)
5. **My Saved Recipes** (`/cyberchef/saved-recipes`)
6. **Data Encoding and Decoding** (`/cyberchef/domain/encoding`)
7. **Cryptography and Hashing** (`/cyberchef/domain/cryptography`)
8. **Digital Forensics** (`/cyberchef/domain/forensics`)
9. **Threat Intelligence Analysis** (`/cyberchef/domain/threat-intel`)
10. **CyberChef Assessments** (`/cyberchef/assessments`)
11. **CyberChef Worksheets** (`/cyberchef/worksheets`)
12. **CyberChef Results** (`/cyberchef/results`)
13. **Instructor Management** (`/cyberchef/manage` — strictly restricted to `instructor`, `training_admin`, `super_admin`)

---

## 4. Database Schema Extensions (Additive Migration `2026_12_06_000001`)

| Table | Purpose |
| :--- | :--- |
| `cyberchef_operation_policies` | Named operation allow-lists, mandatory network-op blocklist, file-size, step, and timeout caps. |
| `cyberchef_exercises` *(extended)* | Adds `operation_policy_id`, `permitted_operations_json`, `acceptable_alternative_recipes_json`, `status`, `version_number`, `release_solutions_after_grading`, `created_by`. |
| `cyberchef_exercise_versions` | Immutable exercise version snapshots (`v1`, `v2`, ...). |
| `cyberchef_datasets` | Harmless approved cross-module datasets (`DS-INT-01`..`DS-EXM-01`) with internal `dataset_uid` and SHA-256 digests. |
| `cyberchef_recipe_templates` | Curated Recipe Library templates (`TPL-ENC-01`..`TPL-TI-02`) + instructor templates. |
| `cyberchef_saved_recipes` | Trainee/staff personal saved recipes (`403`-isolated to owner). |
| `cyberchef_exercise_assignments` | Assigns exercises to courses & cohorts with mode, attempt limits, and due dates. |

---

## 5. Cross-Module Handoff Protocol

All simulator laboratories, Virtual SOC, LMS, and Examination Centre practice flows launch CyberChef via `POST /cyberchef/handoff` passing **only internal identifiers** (`dataset_uid`, `source_lab_code`, or `source_module`) — never raw training inputs or assessment answers in URL query strings.

---

## 6. Safe Upgrade Procedure for Upstream GCHQ CyberChef

1. Inspect the new official release notes and Apache-2.0 license on `https://github.com/gchq/CyberChef/releases`.
2. Download the official release zip and verify its SHA-256 checksum.
3. Extract into a staging directory, inspect any newly added network-enabled operations, and update `PERMANENTLY_BLOCKED_OPS` in `public/tools/cyberchef/greg-bridge.js` and `FORBIDDEN_NETWORK_OPS` in `app/Services/CyberChef/CyberChefRecipeNormalizer.php` if required.
4. Replace the upstream assets under `public/tools/cyberchef/`, preserve `LICENSE`, `ATTRIBUTION.md`, `.htaccess`, and `greg-bridge.js`, and regenerate `index.html` by injecting the CSP meta tag and `<script src="greg-bridge.js"></script>` before `assets/main.js`.
5. Update `public/tools/cyberchef/VERSION.json` with the new release tag and SHA-256.
6. Run `php artisan test tests/Feature/OfficialCyberChefIntegrationTest.php tests/Feature/CyberChefLaboratoryTest.php --compact` to verify installation, isolation, and scoring before deploying.
