# Attribution & License Notice — Official GCHQ CyberChef

This directory hosts an unmodified upstream production distribution of **CyberChef** (`v10.19.4`), developed by **GCHQ** (Crown Copyright 2016–2024), together with Greg & Co. ICT Hub's isolated offline host bridge (`index.html`, `greg-bridge.js`, `.htaccess`).

- **Upstream Repository:** https://github.com/gchq/CyberChef
- **Pinned Release Tag:** `v10.19.4`
- **Upstream Zip SHA-256:** `3788b29ffb54f5784968fcf998286f0f75670be8a92e40eb683743ebaab97510`
- **License:** Apache License, Version 2.0 (full text preserved verbatim in `LICENSE` and all third-party `*.LICENSE.txt` notices retained in this directory).

## Local Integration Modifications (Apache-2.0 Section 4(b) Notice)
1. `CyberChef_v10.19.4.html`, `assets/*`, `modules/*`, and `images/*` are preserved verbatim from the official release archive.
2. `index.html` is derived from `CyberChef_v10.19.4.html` with a single `<script src="greg-bridge.js"></script>` and offline CSP meta tag inserted in `<head>`.
3. `greg-bridge.js` enforces offline sandbox isolation (blocking external `fetch`/`XHR`/`WebSocket`, blocking network operations `HTTP Request`, `DNS over HTTPS`, `Show on Map`, `Resolve DNS`, scrubbing URL hashes, and exposing a same-origin validated `postMessage` bridge).
4. `.htaccess` enforces browser-level CSP and security headers on `/tools/cyberchef/`.
