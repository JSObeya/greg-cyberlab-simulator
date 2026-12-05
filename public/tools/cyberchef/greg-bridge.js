/*
 * Greg & Co. CyberLab — Hardened Offline Bridge for Official GCHQ CyberChef (v10.19.4)
 * Enforces strict offline network isolation, zero URL input leakage, operation policy guards,
 * and validated same-origin postMessage communication with the host training platform.
 */
(function () {
    'use strict';

    var ORIGIN = window.location.origin;
    var ALLOWED_PREFIX = ORIGIN + '/tools/cyberchef/';
    var CHANNEL = 'GREG_CYBERCHEF_BRIDGE';

    var PERMANENTLY_BLOCKED_OPS = [
        'http request',
        'dns over https',
        'show on map',
        'resolve dns'
    ];

    var activePolicy = {
        blockedOps: PERMANENTLY_BLOCKED_OPS.slice(),
        permittedOps: null,
        maxFileSizeBytes: 1024 * 1024,
        maxRecipeSteps: 25
    };

    function isAllowedLocalAssetUrl(url) {
        if (!url) return false;
        var s = String(url).trim();
        if (s.indexOf('blob:') === 0 || s.indexOf('data:') === 0) return true;
        try {
            var resolved = new URL(s, window.location.href);
            return resolved.origin === ORIGIN && resolved.href.indexOf(ALLOWED_PREFIX) === 0;
        } catch (e) {
            return false;
        }
    }

    // 1. Hard Network Isolation Guards (belt-and-suspenders alongside CSP)
    var nativeFetch = window.fetch;
    if (typeof nativeFetch === 'function') {
        window.fetch = function (resource, init) {
            var url = typeof resource === 'string' ? resource : (resource && resource.url);
            if (!isAllowedLocalAssetUrl(url)) {
                notifyParent('POLICY_VIOLATION', {
                    reason: 'Blocked external or unauthorized network request via fetch().',
                    blocked_target: 'external_request_redacted'
                });
                return Promise.reject(new Error('Network requests are strictly prohibited in the Greg & Co. Offline CyberChef Laboratory.'));
            }
            return nativeFetch.call(window, resource, init);
        };
    }

    var nativeXhrOpen = XMLHttpRequest.prototype.open;
    XMLHttpRequest.prototype.open = function (method, url) {
        if (!isAllowedLocalAssetUrl(url)) {
            notifyParent('POLICY_VIOLATION', {
                reason: 'Blocked external or unauthorized network request via XMLHttpRequest.',
                blocked_target: 'external_request_redacted'
            });
            throw new Error('Network requests are strictly prohibited in the Greg & Co. Offline CyberChef Laboratory.');
        }
        return nativeXhrOpen.apply(this, arguments);
    };

    window.WebSocket = function () {
        throw new Error('WebSocket connections are strictly disabled in the Greg & Co. Offline CyberChef Laboratory.');
    };
    if (window.EventSource) {
        window.EventSource = function () {
            throw new Error('EventSource connections are strictly disabled in the Greg & Co. Offline CyberChef Laboratory.');
        };
    }
    if (navigator && navigator.sendBeacon) {
        navigator.sendBeacon = function () { return false; };
    }

    // 2. Prevent CyberChef from writing sensitive inputs or answers into URL hash/query strings
    try {
        var origReplace = history.replaceState.bind(history);
        var origPush = history.pushState.bind(history);
        history.replaceState = function (state, title, url) {
            if (typeof url === 'string' && (url.indexOf('#') !== -1 || url.indexOf('input=') !== -1 || url.indexOf('recipe=') !== -1)) {
                return origReplace(state, title, window.location.pathname);
            }
            return origReplace(state, title, url);
        };
        history.pushState = function (state, title, url) {
            if (typeof url === 'string' && (url.indexOf('#') !== -1 || url.indexOf('input=') !== -1 || url.indexOf('recipe=') !== -1)) {
                return origPush(state, title, window.location.pathname);
            }
            return origPush(state, title, url);
        };
    } catch (e) {}

    function notifyParent(type, payload) {
        try {
            if (window.parent && window.parent !== window) {
                window.parent.postMessage({
                    channel: CHANNEL,
                    type: type,
                    payload: payload || {}
                }, ORIGIN);
            }
        } catch (e) {}
    }

    function isOpBlocked(opName) {
        if (!opName) return false;
        var lower = String(opName).trim().toLowerCase();
        if (PERMANENTLY_BLOCKED_OPS.indexOf(lower) !== -1) return true;
        if (activePolicy.blockedOps.indexOf(lower) !== -1) return true;
        return false;
    }

    function sanitizeRecipeConfig(recipe) {
        if (!Array.isArray(recipe)) return [];
        var clean = [];
        var blocked = [];
        for (var i = 0; i < recipe.length && clean.length < activePolicy.maxRecipeSteps; i++) {
            var item = recipe[i];
            if (!item || !item.op) continue;
            if (isOpBlocked(item.op)) {
                blocked.push(item.op);
                continue;
            }
            clean.push(item);
        }
        if (blocked.length > 0) {
            notifyParent('POLICY_VIOLATION', {
                reason: 'Removed prohibited network operations from recipe: ' + blocked.join(', '),
                blocked_ops: blocked
            });
        }
        return clean;
    }

    // 3. Enforce DOM hiding/disabling of blocked network operations in GCHQ CyberChef UI
    function enforceBlockedOpsInDom() {
        var nodes = document.querySelectorAll('#categories li.operation, #search-results li.operation');
        for (var i = 0; i < nodes.length; i++) {
            var el = nodes[i];
            var text = (el.textContent || '').trim().toLowerCase();
            if (isOpBlocked(text)) {
                el.style.display = 'none';
                el.setAttribute('aria-hidden', 'true');
                el.setAttribute('data-greg-blocked', 'true');
            }
        }
    }

    // Enforce file size limit on CyberChef file inputs
    function enforceFileLimits() {
        var fileInput = document.getElementById('open-file');
        if (fileInput && !fileInput.dataset.gregGuarded) {
            fileInput.dataset.gregGuarded = '1';
            fileInput.addEventListener('change', function (evt) {
                var files = fileInput.files || [];
                for (var i = 0; i < files.length; i++) {
                    if (files[i].size > activePolicy.maxFileSizeBytes) {
                        evt.stopImmediatePropagation();
                        fileInput.value = '';
                        notifyParent('POLICY_VIOLATION', {
                            reason: 'File exceeds maximum permitted training upload size (' + Math.round(activePolicy.maxFileSizeBytes / 1024) + ' KB).'
                        });
                        return;
                    }
                }
            }, true);
        }
    }

    function readCyberChefState() {
        var app = window.app;
        var recipe = [];
        var input = '';
        var output = '';
        var status = 'ready';

        try {
            if (app && typeof app.getRecipeConfig === 'function') {
                recipe = app.getRecipeConfig() || [];
            }
        } catch (e) {}

        try {
            if (app && typeof app.getInput === 'function') {
                input = String(app.getInput() || '');
            } else if (app && app.manager && app.manager.input && typeof app.manager.input.getInput === 'function') {
                input = String(app.manager.input.getInput() || '');
            }
        } catch (e) {}

        try {
            if (app && app.manager && app.manager.output && typeof app.manager.output.getOutput === 'function') {
                output = String(app.manager.output.getOutput() || '');
            } else {
                var outEl = document.querySelector('#output-text .cm-content, #output-text textarea, #output-text');
                if (outEl) output = String(outEl.innerText || outEl.value || '');
            }
        } catch (e) {}

        var bakeInfo = document.getElementById('bake-info');
        if (bakeInfo && bakeInfo.textContent) {
            status = bakeInfo.textContent.trim();
        }

        // Scrub any blocked op if somehow inserted
        var hasBlocked = recipe.some(function (r) { return r && isOpBlocked(r.op); });
        if (hasBlocked && app && typeof app.setRecipeConfig === 'function') {
            recipe = sanitizeRecipeConfig(recipe);
            try { app.setRecipeConfig(recipe); } catch (e) {}
        }

        return {
            recipe: recipe,
            input: input,
            input_length: input.length,
            output: output,
            output_length: output.length,
            status: status
        };
    }

    function applyInputToApp(text) {
        var app = window.app;
        if (!app) return false;
        try {
            if (typeof app.setInput === 'function') {
                app.setInput(String(text || ''));
            } else if (app.manager && app.manager.input && typeof app.manager.input.setInput === 'function') {
                app.manager.input.setInput(String(text || ''));
            }
            if (typeof app.bake === 'function') {
                app.bake();
            }
            return true;
        } catch (e) {
            return false;
        }
    }

    function applyRecipeToApp(recipe) {
        var app = window.app;
        if (!app || typeof app.setRecipeConfig !== 'function') return false;
        try {
            var clean = sanitizeRecipeConfig(recipe);
            app.setRecipeConfig(clean);
            if (typeof app.bake === 'function') {
                app.bake();
            }
            return true;
        } catch (e) {
            return false;
        }
    }

    // 4. Validated Same-Origin Message Listener
    window.addEventListener('message', function (event) {
        if (event.origin !== ORIGIN) return;
        if (window.parent && event.source !== window.parent) return;
        var msg = event.data;
        if (!msg || msg.channel !== CHANNEL || typeof msg.type !== 'string') return;

        var payload = msg.payload || {};
        switch (msg.type) {
            case 'SET_POLICY':
                if (Array.isArray(payload.blocked_operations)) {
                    var merged = PERMANENTLY_BLOCKED_OPS.slice();
                    payload.blocked_operations.forEach(function (op) {
                        var l = String(op).trim().toLowerCase();
                        if (merged.indexOf(l) === -1) merged.push(l);
                    });
                    activePolicy.blockedOps = merged;
                }
                if (typeof payload.max_file_size_kb === 'number' && payload.max_file_size_kb > 0) {
                    activePolicy.maxFileSizeBytes = payload.max_file_size_kb * 1024;
                }
                if (typeof payload.max_recipe_steps === 'number' && payload.max_recipe_steps > 0) {
                    activePolicy.maxRecipeSteps = payload.max_recipe_steps;
                }
                enforceBlockedOpsInDom();
                notifyParent('POLICY_APPLIED', { blocked_count: activePolicy.blockedOps.length });
                break;

            case 'LOAD_DATASET':
                applyInputToApp(payload.input || '');
                setTimeout(function () { notifyParent('STATE_SYNC', readCyberChefState()); }, 250);
                break;

            case 'LOAD_RECIPE':
                applyRecipeToApp(payload.recipe || []);
                setTimeout(function () { notifyParent('STATE_SYNC', readCyberChefState()); }, 300);
                break;

            case 'LOAD_BUNDLE':
                if (typeof payload.input === 'string') {
                    applyInputToApp(payload.input);
                }
                if (Array.isArray(payload.recipe)) {
                    applyRecipeToApp(payload.recipe);
                }
                setTimeout(function () { notifyParent('STATE_SYNC', readCyberChefState()); }, 350);
                break;

            case 'RESET_WORKSPACE':
                applyRecipeToApp([]);
                applyInputToApp('');
                setTimeout(function () { notifyParent('STATE_SYNC', readCyberChefState()); }, 200);
                break;

            case 'GET_STATE':
                notifyParent('STATE_SYNC', readCyberChefState());
                break;
        }
    });

    // 5. Boot Observer: wait for GCHQ CyberChef `window.app` to initialize, set dark theme option if unset, enforce guards
    var readyNotified = false;
    function bootCheck() {
        enforceBlockedOpsInDom();
        enforceFileLimits();

        if (!readyNotified && window.app && typeof window.app.getRecipeConfig === 'function') {
            readyNotified = true;
            // Observe DOM changes in Operations & Recipe panes
            var observer = new MutationObserver(function () {
                enforceBlockedOpsInDom();
            });
            observer.observe(document.body, { childList: true, subtree: true });

            // Periodic lightweight sync so parent worksheet always has fresh recipe/output
            setInterval(function () {
                notifyParent('STATE_SYNC', readCyberChefState());
            }, 1500);

            // Immediately push state on Bake click
            var bakeBtn = document.getElementById('bake');
            if (bakeBtn) {
                bakeBtn.addEventListener('click', function () {
                    setTimeout(function () { notifyParent('STATE_SYNC', readCyberChefState()); }, 300);
                });
            }

            notifyParent('READY', { version: 'v10.19.4', engine: 'official-gchq-cyberchef' });
        }
    }

    setInterval(bootCheck, 400);
})();
