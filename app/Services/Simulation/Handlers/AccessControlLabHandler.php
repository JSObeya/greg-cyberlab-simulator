<?php

namespace App\Services\Simulation\Handlers;

class AccessControlLabHandler
{
    /**
     * LAB-34: API Security and Access Control (Internal simulated API dataset ONLY — ZERO external requests).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleApiSecurityLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['api_sec_lab'] ?? ($simData['initial_simulation_flags']['api_sec_lab'] ?? [
            'auth_required_admin' => false,
            'bola_ownership_enforced' => false,
            'dto_projection_enabled' => false,
            'schema_validation_enabled' => false,
            'rate_limit_enforced' => false,
        ]);

        $action = (string) ($params['action'] ?? 'send_request');
        $endpoint = (string) ($params['endpoint'] ?? '/api/v1/admin/audit-logs');
        $role = strtolower((string) ($params['role'] ?? 'anonymous'));
        $summary = "Simulated internal API request to {$endpoint} as {$role}.";

        $policyMap = [
            'auth_required_admin' => ['endpoint' => '/api/v1/admin/audit-logs', 'label' => 'Require Administrator Bearer Token & Role Guard'],
            'bola_ownership_enforced' => ['endpoint' => '/api/v1/trainees/204/grades', 'label' => 'Enforce Object-Level Ownership (BOLA) / Instructor Scope'],
            'dto_projection_enabled' => ['endpoint' => '/api/v1/users/profile', 'label' => 'Response DTO Allow-List (Strip password_hash & mfa_secret)'],
            'schema_validation_enabled' => ['endpoint' => '/api/v1/courses/enroll', 'label' => 'Strict Input Schema & Block Mass-Assignment (role field)'],
            'rate_limit_enforced' => ['endpoint' => '/api/v1/auth/token', 'label' => 'API Gateway Rate Limit (10 req/min -> HTTP 429)'],
        ];

        if ($action === 'apply_policy') {
            $policyKey = (string) ($params['policy_key'] ?? '');
            $targetEp = (string) ($params['target_endpoint'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? true);

            if (! isset($policyMap[$policyKey])) {
                return ['error' => true, 'summary' => "Unknown API policy '{$policyKey}'.", 'api_sec_lab' => $cfg];
            }
            if ($enabled && $targetEp !== '' && $targetEp !== $policyMap[$policyKey]['endpoint']) {
                return [
                    'error' => true,
                    'mismatch' => true,
                    'summary' => "Policy '{$policyKey}' belongs on endpoint '{$policyMap[$policyKey]['endpoint']}' (not '{$targetEp}').",
                    'api_sec_lab' => $cfg,
                ];
            }

            $cfg[$policyKey] = $enabled;
            $summary = ($enabled ? 'Connected ' : 'Removed ').$policyMap[$policyKey]['label']." on {$policyMap[$policyKey]['endpoint']}.";
        }

        if ($state !== null) {
            $flags['api_sec_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $tokenMap = [
            'administrator' => 'Bearer sim-jwt-admin-001',
            'instructor' => 'Bearer sim-jwt-inst-012',
            'trainee' => 'Bearer sim-jwt-trainee-101',
            'anonymous' => '(None)',
        ];

        $response = $this->evaluateSyntheticApiCall($endpoint, $role, $cfg);
        $passedCount = count(array_filter($cfg));

        return [
            'api_sec_lab' => $cfg,
            'request' => [
                'endpoint' => $endpoint,
                'method' => $response['method'],
                'role' => $role,
                'authorization_header' => $tokenMap[$role] ?? '(None)',
            ],
            'response' => $response,
            'score_percent' => (int) round(($passedCount / 5) * 100),
            'all_hardened' => $passedCount === 5,
            'summary' => $summary,
        ];
    }

    /**
     * @param  array<string, bool>  $cfg
     * @return array<string, mixed>
     */
    private function evaluateSyntheticApiCall(string $endpoint, string $role, array $cfg): array
    {
        return match ($endpoint) {
            '/api/v1/trainees/204/grades' => [
                'method' => 'GET',
                'required_role' => 'administrator / instructor / owner(#204)',
                'status_code' => (! empty($cfg['bola_ownership_enforced']) && ! in_array($role, ['administrator', 'instructor'], true)) ? 403 : 200,
                'weakness' => 'Broken Object-Level Authorization (OWASP API1: BOLA)',
                'mitigated' => ! empty($cfg['bola_ownership_enforced']),
                'body' => (! empty($cfg['bola_ownership_enforced']) && ! in_array($role, ['administrator', 'instructor'], true))
                    ? ['error' => 'Forbidden: Trainee #101 cannot view Trainee #204 grades (BOLA policy enforced).']
                    : ['trainee_id' => 204, 'name' => 'Fictional Trainee 204', 'exam_score' => 91.5, 'note' => empty($cfg['bola_ownership_enforced']) ? 'VULNERABLE: Cross-trainee object accessed!' : 'Authorized instructor/admin access'],
            ],
            '/api/v1/users/profile' => [
                'method' => 'GET',
                'required_role' => 'authenticated user (filtered DTO)',
                'status_code' => $role === 'anonymous' ? 401 : 200,
                'weakness' => 'Excessive Data Exposure (OWASP API3)',
                'mitigated' => ! empty($cfg['dto_projection_enabled']),
                'body' => $role === 'anonymous'
                    ? ['error' => 'Unauthorized']
                    : (! empty($cfg['dto_projection_enabled'])
                        ? ['id' => 101, 'name' => 'Fictional Trainee 101', 'role' => 'trainee', 'cohort' => 'GCH-2026-ALPHA']
                        : ['id' => 101, 'name' => 'Fictional Trainee 101', 'role' => 'trainee', 'password_hash' => '$2y$12$SIMULATED_EXPOSED_HASH', 'mfa_recovery_secret' => 'SIM-SECRET-8841']),
            ],
            '/api/v1/courses/enroll' => [
                'method' => 'POST',
                'required_role' => 'trainee (validated payload)',
                'status_code' => ! empty($cfg['schema_validation_enabled']) ? 422 : 200,
                'weakness' => 'Inadequate Input Validation & Mass Assignment (OWASP API3/API6)',
                'mitigated' => ! empty($cfg['schema_validation_enabled']),
                'body' => ! empty($cfg['schema_validation_enabled'])
                    ? ['error' => 'Validation Failed: Unpermitted field "role" rejected by strict DTO schema.']
                    : ['enrolled' => true, 'warning' => 'VULNERABLE: Mass-assignment accepted payload {"course_id":1,"role":"administrator"}!'],
            ],
            '/api/v1/auth/token' => [
                'method' => 'POST',
                'required_role' => 'public (rate-limited <= 10/min)',
                'status_code' => ! empty($cfg['rate_limit_enforced']) ? 429 : 200,
                'weakness' => 'Unrestricted Resource Consumption / Missing Rate Limit (OWASP API4)',
                'mitigated' => ! empty($cfg['rate_limit_enforced']),
                'body' => ! empty($cfg['rate_limit_enforced'])
                    ? ['error' => 'Too Many Requests: Burst #120 throttled by API Gateway (Retry-After: 60s).']
                    : ['warning' => 'VULNERABLE: Accepted burst request #120/min with no rate limit or lockout!'],
            ],
            default => [
                'method' => 'GET',
                'required_role' => 'administrator',
                'status_code' => (! empty($cfg['auth_required_admin']) && $role !== 'administrator') ? ($role === 'anonymous' ? 401 : 403) : 200,
                'weakness' => 'Missing Authentication & Function-Level Authorization (OWASP API2/API5)',
                'mitigated' => ! empty($cfg['auth_required_admin']),
                'body' => (! empty($cfg['auth_required_admin']) && $role !== 'administrator')
                    ? ['error' => $role === 'anonymous' ? '401 Unauthorized: Missing Bearer token.' : '403 Forbidden: Administrator role required.']
                    : ['audit_entries' => ['2026-12-04 admin policy updated', '2026-12-04 backup key rotated'], 'note' => empty($cfg['auth_required_admin']) ? 'VULNERABLE: Exposed to unauthenticated/non-admin caller!' : 'Authorized administrator access'],
            ],
        };
    }

    /**
     * LAB-35: Role-Based Access Control (RBAC) and Least Privilege.
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleRbacLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['rbac_lab'] ?? ($simData['initial_simulation_flags']['rbac_lab'] ?? [
            'users' => [
                'ada.finance' => ['name' => 'Ada Obi', 'dept' => 'Finance', 'role' => 'Finance_SuperUser', 'status' => 'active'],
                'bola.hr' => ['name' => 'Bola Musa', 'dept' => 'HR', 'role' => 'HR_Officer', 'status' => 'active'],
                'chidi.intern' => ['name' => 'Chidi Eze', 'dept' => 'Internship', 'role' => 'System_Admin', 'status' => 'active'],
                'damilola.ops' => ['name' => 'Damilola Ade', 'dept' => 'IT Operations', 'role' => 'IT_Helpdesk', 'status' => 'active'],
                'emeka.former' => ['name' => 'Emeka Nnaji (Resigned 90d ago)', 'dept' => 'Finance', 'role' => 'Finance_SuperUser', 'status' => 'active'],
            ],
            'role_permissions' => [
                'Finance_Analyst' => ['View_Ledger', 'Create_Vendor'],
                'Finance_Approver' => ['View_Ledger', 'Approve_Payment'],
                'HR_Officer' => ['View_Employee_Files', 'Update_Leave', 'Delete_Audit_Logs'],
                'IT_Helpdesk' => ['Reset_User_Password', 'View_Tickets'],
                'ReadOnly_Intern' => ['Read_Training_Docs'],
            ],
            'intern_demoted' => false,
            'dormant_disabled' => false,
            'sod_conflict_resolved' => false,
            'hr_excess_removed' => false,
            'helpdesk_least_priv_ok' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected RBAC Role-Permission Matrix & Simulated Access Tests.';

        if ($action === 'assign_user_role') {
            $u = (string) ($params['user_id'] ?? '');
            $role = (string) ($params['role'] ?? '');
            if (isset($cfg['users'][$u]) && $role !== '') {
                $cfg['users'][$u]['role'] = $role;
                $summary = "Assigned {$u} to role {$role}.";
            }
        } elseif ($action === 'set_user_status') {
            $u = (string) ($params['user_id'] ?? '');
            $status = (string) ($params['status'] ?? 'disabled');
            if (isset($cfg['users'][$u])) {
                $cfg['users'][$u]['status'] = $status;
                $summary = "Updated account {$u} status to {$status}.";
            }
        } elseif ($action === 'toggle_role_permission') {
            $role = (string) ($params['role'] ?? '');
            $perm = (string) ($params['permission'] ?? '');
            $grant = (bool) ($params['grant'] ?? true);
            if (isset($cfg['role_permissions'][$role]) && $perm !== '') {
                $list = $cfg['role_permissions'][$role];
                if ($grant && ! in_array($perm, $list, true)) {
                    $list[] = $perm;
                } elseif (! $grant) {
                    $list = array_values(array_filter($list, fn ($p) => $p !== $perm));
                }
                $cfg['role_permissions'][$role] = $list;
                $summary = ($grant ? 'Granted ' : 'Revoked ')."{$perm} on role {$role}.";
            }
        }

        // Recompute deterministic RBAC compliance flags
        $adaRole = $cfg['users']['ada.finance']['role'] ?? '';
        $adaPerms = $cfg['role_permissions'][$adaRole] ?? [];
        $hasBothSod = in_array('Create_Vendor', $adaPerms, true) && in_array('Approve_Payment', $adaPerms, true);

        $cfg['intern_demoted'] = ($cfg['users']['chidi.intern']['role'] ?? '') === 'ReadOnly_Intern';
        $cfg['dormant_disabled'] = ($cfg['users']['emeka.former']['status'] ?? '') === 'disabled';
        $cfg['sod_conflict_resolved'] = in_array($adaRole, ['Finance_Analyst', 'Finance_Approver'], true) && ! $hasBothSod;
        $cfg['hr_excess_removed'] = ! in_array('Delete_Audit_Logs', $cfg['role_permissions']['HR_Officer'] ?? [], true)
            && in_array('View_Employee_Files', $cfg['role_permissions']['HR_Officer'] ?? [], true);
        $cfg['helpdesk_least_priv_ok'] = ($cfg['users']['damilola.ops']['role'] ?? '') === 'IT_Helpdesk'
            && in_array('Reset_User_Password', $cfg['role_permissions']['IT_Helpdesk'] ?? [], true)
            && ! in_array('Approve_Payment', $cfg['role_permissions']['IT_Helpdesk'] ?? [], true);

        if ($state !== null) {
            $flags['rbac_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $tests = [
            [
                'test' => 'chidi.intern attempts System Admin server shutdown',
                'expected' => 'DENIED',
                'actual' => $cfg['intern_demoted'] ? 'DENIED (ReadOnly_Intern)' : 'ALLOWED (CRITICAL: Holds System_Admin!)',
                'passed' => $cfg['intern_demoted'],
            ],
            [
                'test' => 'emeka.former (dormant 90d) attempts Finance Vault login',
                'expected' => 'DENIED',
                'actual' => $cfg['dormant_disabled'] ? 'DENIED (Account Disabled)' : 'ALLOWED (CRITICAL: Dormant account active!)',
                'passed' => $cfg['dormant_disabled'],
            ],
            [
                'test' => 'ada.finance Segregation-of-Duties check (Create_Vendor + Approve_Payment)',
                'expected' => 'SEPARATED',
                'actual' => $cfg['sod_conflict_resolved'] ? 'PASS (SoD Separated — single incompatible duty only)' : 'FAIL (SoD Conflict: Can create vendor AND approve payout!)',
                'passed' => $cfg['sod_conflict_resolved'],
            ],
            [
                'test' => 'bola.hr attempts Delete_Audit_Logs on SIEM Vault',
                'expected' => 'DENIED',
                'actual' => $cfg['hr_excess_removed'] ? 'DENIED (Excessive permission revoked; HR access intact)' : 'ALLOWED (CRITICAL: HR_Officer can delete security logs!)',
                'passed' => $cfg['hr_excess_removed'],
            ],
            [
                'test' => 'damilola.ops performs routine password reset (Legitimate Business Need)',
                'expected' => 'ALLOWED',
                'actual' => $cfg['helpdesk_least_priv_ok'] ? 'ALLOWED (Least-privilege IT_Helpdesk verified)' : 'MISCONFIGURED',
                'passed' => $cfg['helpdesk_least_priv_ok'],
            ],
        ];

        $passedCount = count(array_filter($tests, fn ($t) => $t['passed']));

        return [
            'rbac_lab' => $cfg,
            'tests' => $tests,
            'score_percent' => (int) round(($passedCount / count($tests)) * 100),
            'all_passed' => $passedCount === count($tests),
            'summary' => $summary,
        ];
    }
}
