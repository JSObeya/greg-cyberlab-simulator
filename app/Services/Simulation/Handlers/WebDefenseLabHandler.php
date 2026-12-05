<?php

namespace App\Services\Simulation\Handlers;

class WebDefenseLabHandler
{
    /**
     * LAB-31: SQL Injection Recognition and Prevention (100% synthetic — ZERO real SQL execution).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleSqliLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['sqli_lab'] ?? ($simData['initial_simulation_flags']['sqli_lab'] ?? [
            'login_query_parameterized' => false,
            'login_params_bound' => false,
            'search_query_parameterized' => false,
            'input_allowlist_enabled' => false,
            'tests_verified' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $slotMap = [
            'login_query_slot' => ['expected' => 'prepared_statement', 'flag' => 'login_query_parameterized', 'label' => 'PDO::prepare() Parameterized Login Query'],
            'login_bind_slot' => ['expected' => 'bound_parameters', 'flag' => 'login_params_bound', 'label' => 'Typed Parameter Binding ($stmt->execute([:user]))'],
            'search_query_slot' => ['expected' => 'parameterized_search', 'flag' => 'search_query_parameterized', 'label' => 'Parameterized Employee Lookup Query'],
            'input_validation_slot' => ['expected' => 'allowlist_validation', 'flag' => 'input_allowlist_enabled', 'label' => 'Strict Allow-List Input Validation (^EMP-[0-9]{3}$)'],
        ];

        $summary = 'Inspected simplified source code & synthetic database records.';

        if ($action === 'place_component') {
            $slot = (string) ($params['slot'] ?? '');
            $card = (string) ($params['card'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? true);

            if (! isset($slotMap[$slot])) {
                return ['error' => true, 'summary' => "Unknown configuration slot '{$slot}'.", 'sqli_lab' => $cfg];
            }

            if ($enabled && $card !== '' && $card !== $slotMap[$slot]['expected']) {
                return [
                    'error' => true,
                    'mismatch' => true,
                    'summary' => "Component '{$card}' does not fit slot '{$slot}'. Place '{$slotMap[$slot]['expected']}' here instead.",
                    'sqli_lab' => $cfg,
                ];
            }

            $cfg[$slotMap[$slot]['flag']] = $enabled;
            $summary = ($enabled ? 'Configured ' : 'Removed ').$slotMap[$slot]['label'].'.';
        }

        $loginSafe = ! empty($cfg['login_query_parameterized']) && ! empty($cfg['login_params_bound']);
        $searchSafe = ! empty($cfg['search_query_parameterized']) && ! empty($cfg['input_allowlist_enabled']);
        $allHardened = $loginSafe && $searchSafe;

        if ($action === 'run_tests' && $allHardened) {
            $cfg['tests_verified'] = true;
            $summary = 'All synthetic SQLi security tests BLOCKED malicious patterns while legitimate login & lookup passed 100%.';
        } elseif ($action === 'run_tests') {
            $cfg['tests_verified'] = false;
            $summary = 'Synthetic security tests detected remaining string-concatenation SQL injection risks!';
        }

        if ($state !== null) {
            $flags['sqli_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $tests = [
            [
                'id' => 'sqli_login_bypass',
                'type' => 'security',
                'input' => "username = \"admin' OR '1'='1\"",
                'passed' => $loginSafe,
                'outcome' => $loginSafe
                    ? 'BLOCKED (Safe): Parameterized placeholder treated quote payload as literal text -> 0 rows returned, unauthorized login denied.'
                    : 'VULNERABLE: String concatenation altered WHERE clause -> bypassed auth and returned fictional user director_oma!',
            ],
            [
                'id' => 'sqli_search_union',
                'type' => 'security',
                'input' => "employee_id = \"EMP-102' UNION SELECT salary FROM payroll --\"",
                'passed' => $searchSafe,
                'outcome' => $searchSafe
                    ? 'BLOCKED (Safe): Rejected by ^EMP-[0-9]{3}$ allow-list and bound strictly as parameter -> 422 Invalid Employee ID.'
                    : 'VULNERABLE: Concatenated search query exposed synthetic confidential payroll columns!',
            ],
            [
                'id' => 'func_legit_login',
                'type' => 'functional',
                'input' => 'username = "alice.okonkwo" + valid password',
                'passed' => true,
                'outcome' => 'PASS (200 OK): Legitimate staff user authenticated cleanly via password_verify().',
            ],
            [
                'id' => 'func_legit_search',
                'type' => 'functional',
                'input' => 'employee_id = "EMP-102"',
                'passed' => true,
                'outcome' => 'PASS (200 OK): Returned 1 fictional employee directory record (Bola Adeyemi, Network Analyst).',
            ],
        ];

        return [
            'sqli_lab' => $cfg,
            'all_hardened' => $allHardened,
            'synthetic_db' => [
                ['emp_id' => 'EMP-101', 'username' => 'alice.okonkwo', 'role' => 'Staff', 'department' => 'Operations'],
                ['emp_id' => 'EMP-102', 'username' => 'bola.adeyemi', 'role' => 'Analyst', 'department' => 'SecOps'],
                ['emp_id' => 'EMP-001', 'username' => 'director_oma', 'role' => 'Director', 'department' => 'Executive'],
            ],
            'code_comparison' => [
                'login_before' => '$sql = "SELECT id, password_hash FROM fictional_users WHERE username = \'" . $_POST["username"] . "\'";',
                'login_after' => '$stmt = $pdo->prepare("SELECT id, password_hash FROM fictional_users WHERE username = :username");'."\n".'$stmt->execute(["username" => $username]);',
                'search_before' => '$sql = "SELECT emp_id, full_name FROM directory WHERE emp_id = \'" . $_GET["employee_id"] . "\'";',
                'search_after' => 'if (!preg_match("/^EMP-[0-9]{3}$/", $empId)) { abort(422); }'."\n".'$stmt = $pdo->prepare("SELECT emp_id, full_name FROM directory WHERE emp_id = :id");'."\n".'$stmt->execute(["id" => $empId]);',
            ],
            'tests' => $tests,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-32: Cross-Site Scripting (XSS) Recognition and Prevention (100% inert text — ZERO script execution).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleXssLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['xss_lab'] ?? ($simData['initial_simulation_flags']['xss_lab'] ?? [
            'html_body_encoded' => false,
            'html_attr_encoded' => false,
            'safe_dom_api_used' => false,
            'rich_html_sanitized' => false,
            'csp_enforced' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $contextMap = [
            'html_body' => ['expected' => 'html_entity_encoding', 'flag' => 'html_body_encoded', 'label' => 'HTML Body Contextual Entity Encoding (htmlspecialchars ENT_QUOTES)'],
            'html_attribute' => ['expected' => 'attribute_encoding', 'flag' => 'html_attr_encoded', 'label' => 'Quoted HTML Attribute Encoding'],
            'dom_sink' => ['expected' => 'safe_dom_textcontent', 'flag' => 'safe_dom_api_used', 'label' => 'Safe DOM API (element.textContent instead of innerHTML)'],
            'rich_bio' => ['expected' => 'allowlist_sanitizer', 'flag' => 'rich_html_sanitized', 'label' => 'Allow-List HTML Sanitizer (strips scripts & event handlers)'],
        ];

        $summary = 'Inspected virtual browser HTML contexts and CSP policy.';

        if ($action === 'apply_control') {
            $context = (string) ($params['context'] ?? '');
            $card = (string) ($params['card'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? true);

            if (! isset($contextMap[$context])) {
                return ['error' => true, 'summary' => "Unknown output context '{$context}'.", 'xss_lab' => $cfg];
            }

            if ($enabled && $card !== '' && $card !== $contextMap[$context]['expected']) {
                return [
                    'error' => true,
                    'mismatch' => true,
                    'summary' => "Control '{$card}' is not the right defensive control for '{$context}'. Use '{$contextMap[$context]['expected']}'.",
                    'xss_lab' => $cfg,
                ];
            }

            $cfg[$contextMap[$context]['flag']] = $enabled;
            $summary = ($enabled ? 'Applied ' : 'Removed ').$contextMap[$context]['label'].'.';
        } elseif ($action === 'set_csp') {
            $cfg['csp_enforced'] = (bool) ($params['enabled'] ?? true);
            $summary = $cfg['csp_enforced']
                ? "Enabled supplementary Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'."
                : 'Disabled Content-Security-Policy header.';
        }

        if ($state !== null) {
            $flags['xss_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $contexts = [
            [
                'id' => 'html_body',
                'label' => 'Comment Body (HTML Element Context)',
                'inert_input' => '<script>[INERT-DEMO-TAG]</script> Great session!',
                'before_html' => '<div class="comment"><script>[INERT-DEMO-TAG]</script> Great session!</div>',
                'after_html' => '<div class="comment">&lt;script&gt;[INERT-DEMO-TAG]&lt;/script&gt; Great session!</div>',
                'mitigated' => ! empty($cfg['html_body_encoded']),
                'verdict' => ! empty($cfg['html_body_encoded'])
                    ? 'SAFE: Angle brackets encoded as HTML entities; rendered strictly as inert text.'
                    : 'VULNERABLE: Raw untrusted comment inserted directly into HTML body.',
            ],
            [
                'id' => 'html_attribute',
                'label' => 'Profile Tooltip (HTML Attribute Context)',
                'inert_input' => 'Analyst" onmouseover="[INERT-HANDLER]',
                'before_html' => '<span title="Analyst" onmouseover="[INERT-HANDLER]">Profile</span>',
                'after_html' => '<span title="Analyst&quot; onmouseover=&quot;[INERT-HANDLER]">Profile</span>',
                'mitigated' => ! empty($cfg['html_attr_encoded']),
                'verdict' => ! empty($cfg['html_attr_encoded'])
                    ? 'SAFE: Quotes encoded (&quot;) inside double-quoted attribute; cannot break out.'
                    : 'VULNERABLE: Unescaped quote broke out of title attribute and injected synthetic event handler.',
            ],
            [
                'id' => 'dom_sink',
                'label' => 'Live Preview Pane (Client DOM Sink)',
                'inert_input' => '<img src="x" onerror="[INERT-DOM-EVENT]">',
                'before_html' => 'previewEl.innerHTML = userDraft; // Unsafe HTML sink',
                'after_html' => 'previewEl.textContent = userDraft; // Safe text-only DOM API',
                'mitigated' => ! empty($cfg['safe_dom_api_used']),
                'verdict' => ! empty($cfg['safe_dom_api_used'])
                    ? 'SAFE: textContent treats all markup as plain literal text without HTML parsing.'
                    : 'VULNERABLE: innerHTML parses untrusted input as active DOM nodes.',
            ],
            [
                'id' => 'rich_bio',
                'label' => 'Instructor Bio (Rich Formatted HTML)',
                'inert_input' => '<b>Instructor</b> <script>[INERT]</script> <a href="javascript:[INERT]">Link</a>',
                'before_html' => '<b>Instructor</b> <script>[INERT]</script> <a href="javascript:[INERT]">Link</a>',
                'after_html' => '<b>Instructor</b>  <a>Link</a>',
                'mitigated' => ! empty($cfg['rich_html_sanitized']),
                'verdict' => ! empty($cfg['rich_html_sanitized'])
                    ? 'SAFE: Allow-list sanitizer preserved <b> while stripping <script> and javascript: URI.'
                    : 'VULNERABLE: Unsanitized rich HTML allowed disallowed script tag and javascript: protocol.',
            ],
        ];

        $passedCount = count(array_filter($cfg));

        return [
            'xss_lab' => $cfg,
            'score_percent' => (int) round(($passedCount / 5) * 100),
            'csp_header' => ! empty($cfg['csp_enforced'])
                ? "Content-Security-Policy: default-src 'self'; script-src 'self'; object-src 'none'; base-uri 'self'"
                : 'Content-Security-Policy: (NONE — inline scripts not restricted)',
            'contexts' => $contexts,
            'all_mitigated' => $passedCount === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-33: Secure Session and Cookie Management (fictional cookies only — NEVER touches real browser cookies).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleSessionCookieLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['session_lab'] ?? ($simData['initial_simulation_flags']['session_lab'] ?? [
            'cookie_secure' => false,
            'cookie_httponly' => false,
            'cookie_samesite_strict' => false,
            'idle_timeout_valid' => false,
            'session_id_rotated' => false,
            'logout_invalidated' => false,
            'secure_storage_only' => false,
            'idle_timeout_minutes' => 1440,
            'samesite_value' => 'None',
            'storage_location' => 'localStorage',
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected simulated Browser DevTools cookie & session attributes.';

        if ($action === 'apply_cookie_attr') {
            $attr = strtolower((string) ($params['attribute'] ?? ''));
            $enabled = (bool) ($params['enabled'] ?? true);
            if ($attr === 'secure') {
                $cfg['cookie_secure'] = $enabled;
                $summary = $enabled ? 'Added Secure attribute to fictional cookie GREG_SESSID (HTTPS-only transport).' : 'Removed Secure attribute.';
            } elseif ($attr === 'httponly') {
                $cfg['cookie_httponly'] = $enabled;
                $summary = $enabled ? 'Added HttpOnly attribute to GREG_SESSID (blocks client-side JS document.cookie reads).' : 'Removed HttpOnly attribute.';
            } elseif (in_array($attr, ['samesite', 'samesite_lax', 'samesite_strict'], true)) {
                $cfg['cookie_samesite_strict'] = $enabled;
                $cfg['samesite_value'] = $enabled ? ($attr === 'samesite_strict' ? 'Strict' : 'Lax') : 'None';
                $summary = $enabled ? "Configured SameSite={$cfg['samesite_value']} on GREG_SESSID (CSRF mitigation)." : 'Reset SameSite=None.';
            }
        } elseif ($action === 'update_policy') {
            if (array_key_exists('idle_timeout_minutes', $params)) {
                $mins = max(1, min(1440, (int) $params['idle_timeout_minutes']));
                $cfg['idle_timeout_minutes'] = $mins;
                $cfg['idle_timeout_valid'] = $mins <= 30;
            }
            if (array_key_exists('rotate_on_login', $params)) {
                $cfg['session_id_rotated'] = (bool) $params['rotate_on_login'];
            }
            if (array_key_exists('logout_invalidated', $params)) {
                $cfg['logout_invalidated'] = (bool) $params['logout_invalidated'];
            }
            if (array_key_exists('storage_location', $params)) {
                $loc = (string) $params['storage_location'];
                $cfg['storage_location'] = $loc;
                $cfg['secure_storage_only'] = $loc === 'httponly_cookie';
            }
            $summary = 'Updated simulated Session Manager lifecycle & storage settings.';
        }

        if ($state !== null) {
            $flags['session_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $cookieParts = ['GREG_SESSID=sim_tok_9821a7', 'Path=/', 'Max-Age='.((int) ($cfg['idle_timeout_minutes'] ?? 1440) * 60)];
        if (! empty($cfg['cookie_secure'])) {
            $cookieParts[] = 'Secure';
        }
        if (! empty($cfg['cookie_httponly'])) {
            $cookieParts[] = 'HttpOnly';
        }
        $cookieParts[] = 'SameSite='.($cfg['samesite_value'] ?? 'None');

        $tests = [
            [
                'test' => 'Login Test: Session Identifier Rotation (Anti-Fixation)',
                'passed' => ! empty($cfg['session_id_rotated']),
                'detail' => ! empty($cfg['session_id_rotated'])
                    ? 'PASS: Pre-auth ID sim_pre_001 rotated to fresh post-auth ID sim_tok_9821a7.'
                    : 'FAIL: Session ID remained sim_pre_001 after login (Session Fixation risk!).',
            ],
            [
                'test' => 'Logout Test: Server-Side Session Store Invalidation',
                'passed' => ! empty($cfg['logout_invalidated']),
                'detail' => ! empty($cfg['logout_invalidated'])
                    ? 'PASS: Replaying old token after logout returned HTTP 401 Unauthorized.'
                    : 'FAIL: Cookie cleared in browser only; replaying old token still returned HTTP 200!',
            ],
            [
                'test' => 'Session Timeout & Expired Session Rejection (<= 30m)',
                'passed' => ! empty($cfg['idle_timeout_valid']),
                'detail' => ! empty($cfg['idle_timeout_valid'])
                    ? "PASS: Idle session expired at {$cfg['idle_timeout_minutes']} min -> HTTP 401 Session Expired."
                    : "FAIL: Idle timeout is {$cfg['idle_timeout_minutes']} min (exceeds 30m security policy).",
            ],
            [
                'test' => 'Cookie Flag Audit (Secure + HttpOnly + SameSite)',
                'passed' => ! empty($cfg['cookie_secure']) && ! empty($cfg['cookie_httponly']) && ! empty($cfg['cookie_samesite_strict']),
                'detail' => (! empty($cfg['cookie_secure']) && ! empty($cfg['cookie_httponly']) && ! empty($cfg['cookie_samesite_strict']))
                    ? 'PASS: All three cookie hardening flags enforced on Set-Cookie header.'
                    : 'FAIL: Missing one or more of Secure, HttpOnly, or SameSite=Lax/Strict attributes.',
            ],
            [
                'test' => 'Client Storage Audit (No Token in localStorage)',
                'passed' => ! empty($cfg['secure_storage_only']),
                'detail' => ! empty($cfg['secure_storage_only'])
                    ? 'PASS: Session token kept strictly in HttpOnly cookie; localStorage contains 0 tokens.'
                    : 'FAIL: Fictional session token found exposed in browser localStorage!',
            ],
        ];

        $passedTests = count(array_filter($tests, fn ($t) => $t['passed']));

        return [
            'session_lab' => $cfg,
            'set_cookie_header' => 'Set-Cookie: '.implode('; ', $cookieParts),
            'tests' => $tests,
            'score_percent' => (int) round(($passedTests / count($tests)) * 100),
            'all_passed' => $passedTests === count($tests),
            'summary' => $summary,
        ];
    }
}
