<?php

namespace App\Services\Simulation\Handlers;

class OsDirectoryPkiLabHandler
{
    /**
     * Default virtual Linux filesystem for LAB-36 (strictly in-memory/DB JSON — NEVER touches host files).
     *
     * @return array<string, mixed>
     */
    public function defaultLinuxVfs(): array
    {
        return [
            'users' => [
                'root' => ['uid' => 0, 'gid' => 0, 'groups' => ['root', 'secops', 'finance', 'www-data']],
                'secops' => ['uid' => 1001, 'gid' => 1001, 'groups' => ['secops', 'finance']],
                'www-data' => ['uid' => 33, 'gid' => 33, 'groups' => ['www-data']],
                'intern' => ['uid' => 1050, 'gid' => 1050, 'groups' => ['interns']],
            ],
            'files' => [
                '/etc/greg/db_credentials.conf' => ['type' => 'f', 'owner' => 'root', 'group' => 'interns', 'mode' => '0644', 'size' => 412, 'desc' => 'Database connection credentials'],
                '/srv/finance/payroll_2026.csv' => ['type' => 'f', 'owner' => 'intern', 'group' => 'interns', 'mode' => '0777', 'size' => 2840, 'desc' => 'Confidential fictional payroll'],
                '/opt/scripts/backup.sh' => ['type' => 'f', 'owner' => 'secops', 'group' => 'secops', 'mode' => '0777', 'size' => 620, 'desc' => 'Automated root backup script'],
                '/var/www/portal/index.html' => ['type' => 'f', 'owner' => 'www-data', 'group' => 'interns', 'mode' => '0666', 'size' => 1240, 'desc' => 'Portal landing page'],
                '/srv/audit_logs' => ['type' => 'd', 'owner' => 'root', 'group' => 'interns', 'mode' => '0777', 'size' => 4096, 'desc' => 'SIEM audit log directory'],
            ],
            'db_conf_secured' => false,
            'payroll_secured' => false,
            'backup_script_secured' => false,
            'web_index_secured' => false,
            'audit_dir_secured' => false,
        ];
    }

    /**
     * Convert octal mode like '0640' or '750' into symbolic rwxr-x--- string.
     */
    public function octalToSymbolic(string $mode, string $type = 'f'): string
    {
        $clean = ltrim($mode, '0');
        $clean = str_pad($clean, 3, '0', STR_PAD_LEFT);
        $clean = substr($clean, -3);
        $prefix = $type === 'd' ? 'd' : '-';
        $map = [
            '0' => '---', '1' => '--x', '2' => '-w-', '3' => '-wx',
            '4' => 'r--', '5' => 'r-x', '6' => 'rw-', '7' => 'rwx',
        ];

        return $prefix.($map[$clean[0]] ?? '---').($map[$clean[1]] ?? '---').($map[$clean[2]] ?? '---');
    }

    /**
     * Apply octal (e.g. 640, 0600) or symbolic (e.g. o-rwx, g-w, u+x, go-w) chmod to a 4-digit octal mode.
     */
    public function applyChmodMode(string $currentMode, string $expr): ?string
    {
        if (preg_match('/^0?([0-7]{3})$/', $expr, $m)) {
            return '0'.$m[1];
        }

        $digits = [
            'u' => (int) substr(str_pad(ltrim($currentMode, '0'), 3, '0', STR_PAD_LEFT), -3, 1),
            'g' => (int) substr(str_pad(ltrim($currentMode, '0'), 3, '0', STR_PAD_LEFT), -2, 1),
            'o' => (int) substr(str_pad(ltrim($currentMode, '0'), 3, '0', STR_PAD_LEFT), -1, 1),
        ];

        foreach (explode(',', $expr) as $clause) {
            if (! preg_match('/^([ugoa]*)([+\-=])([rwx]*)$/', trim($clause), $m)) {
                return null;
            }
            $who = $m[1] === '' ? 'ugo' : str_replace('a', 'ugo', $m[1]);
            $op = $m[2];
            $bits = 0;
            if (str_contains($m[3], 'r')) {
                $bits |= 4;
            }
            if (str_contains($m[3], 'w')) {
                $bits |= 2;
            }
            if (str_contains($m[3], 'x')) {
                $bits |= 1;
            }

            foreach (str_split($who) as $w) {
                if (! isset($digits[$w])) {
                    continue;
                }
                if ($op === '+') {
                    $digits[$w] |= $bits;
                } elseif ($op === '-') {
                    $digits[$w] &= (~$bits & 7);
                } else {
                    $digits[$w] = $bits;
                }
            }
        }

        return '0'.$digits['u'].$digits['g'].$digits['o'];
    }

    /**
     * Recompute LAB-36 compliance flags from current virtual filesystem.
     *
     * @param  array<string, mixed>  $vfs
     * @return array<string, mixed>
     */
    public function recomputeLinuxVfsFlags(array $vfs): array
    {
        $f = $vfs['files'] ?? [];

        $db = $f['/etc/greg/db_credentials.conf'] ?? [];
        $vfs['db_conf_secured'] = in_array($db['mode'] ?? '', ['0600', '0640'], true)
            && ($db['owner'] ?? '') === 'root'
            && in_array($db['group'] ?? '', ['root', 'secops'], true);

        $pay = $f['/srv/finance/payroll_2026.csv'] ?? [];
        $vfs['payroll_secured'] = in_array($pay['mode'] ?? '', ['0600', '0640'], true)
            && in_array($pay['owner'] ?? '', ['root', 'secops'], true)
            && ($pay['group'] ?? '') === 'finance';

        $bak = $f['/opt/scripts/backup.sh'] ?? [];
        $vfs['backup_script_secured'] = in_array($bak['mode'] ?? '', ['0700', '0750'], true)
            && in_array($bak['owner'] ?? '', ['root', 'secops'], true)
            && ($bak['group'] ?? '') === 'secops';

        $web = $f['/var/www/portal/index.html'] ?? [];
        $vfs['web_index_secured'] = in_array($web['mode'] ?? '', ['0644', '0640'], true)
            && ($web['owner'] ?? '') === 'www-data'
            && ($web['group'] ?? '') === 'www-data';

        $aud = $f['/srv/audit_logs'] ?? [];
        $vfs['audit_dir_secured'] = in_array($aud['mode'] ?? '', ['0700', '0750'], true)
            && ($aud['owner'] ?? '') === 'root'
            && in_array($aud['group'] ?? '', ['root', 'secops'], true);

        return $vfs;
    }

    /**
     * Evaluate whether a fictional Linux user has r/w/x access on a virtual file.
     *
     * @param  array<string, mixed>  $vfs
     * @return array{read: bool, write: bool, execute: bool}
     */
    public function evaluateLinuxUserAccess(array $vfs, string $username, string $path): array
    {
        $file = $vfs['files'][$path] ?? null;
        $user = $vfs['users'][$username] ?? null;
        if ($file === null || $user === null) {
            return ['read' => false, 'write' => false, 'execute' => false];
        }
        if ($username === 'root') {
            return ['read' => true, 'write' => true, 'execute' => true];
        }

        $mode = str_pad(ltrim((string) $file['mode'], '0'), 3, '0', STR_PAD_LEFT);
        $uDigit = (int) substr($mode, -3, 1);
        $gDigit = (int) substr($mode, -2, 1);
        $oDigit = (int) substr($mode, -1, 1);

        if ($file['owner'] === $username) {
            $bits = $uDigit;
        } elseif (in_array($file['group'], $user['groups'] ?? [], true)) {
            $bits = $gDigit;
        } else {
            $bits = $oDigit;
        }

        return [
            'read' => ($bits & 4) !== 0,
            'write' => ($bits & 2) !== 0,
            'execute' => ($bits & 1) !== 0,
        ];
    }

    /**
     * LAB-36 Graphical File Manager & Access Tester (synchronized 100% with Kali Terminal!).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleLinuxPermsLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $vfs = $flags['linux_vfs_lab'] ?? ($simData['initial_simulation_flags']['linux_vfs_lab'] ?? $this->defaultLinuxVfs());

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Synchronized Virtual Linux Filesystem permissions.';

        if ($action === 'chmod') {
            $path = (string) ($params['path'] ?? '');
            $modeExpr = (string) ($params['mode'] ?? '');
            if (! isset($vfs['files'][$path])) {
                return ['error' => true, 'summary' => "Virtual path '{$path}' not found.", 'linux_vfs_lab' => $vfs];
            }
            $newMode = $this->applyChmodMode((string) $vfs['files'][$path]['mode'], $modeExpr);
            if ($newMode === null) {
                return ['error' => true, 'summary' => "Invalid chmod mode '{$modeExpr}'.", 'linux_vfs_lab' => $vfs];
            }
            $vfs['files'][$path]['mode'] = $newMode;
            $summary = "chmod {$newMode} {$path} applied in virtual filesystem.";
        } elseif ($action === 'chown') {
            $path = (string) ($params['path'] ?? '');
            $owner = (string) ($params['owner'] ?? '');
            $group = (string) ($params['group'] ?? '');
            if (! isset($vfs['files'][$path])) {
                return ['error' => true, 'summary' => "Virtual path '{$path}' not found.", 'linux_vfs_lab' => $vfs];
            }
            if ($owner !== '') {
                $vfs['files'][$path]['owner'] = $owner;
            }
            if ($group !== '') {
                $vfs['files'][$path]['group'] = $group;
            }
            $summary = "chown {$vfs['files'][$path]['owner']}:{$vfs['files'][$path]['group']} {$path} applied in virtual filesystem.";
        }

        $vfs = $this->recomputeLinuxVfsFlags($vfs);
        if ($state !== null) {
            $flags['linux_vfs_lab'] = $vfs;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $testUser = (string) ($params['test_user'] ?? 'intern');
        $accessMatrix = [];
        foreach ($vfs['files'] as $p => $meta) {
            $accessMatrix[] = [
                'path' => $p,
                'owner' => $meta['owner'],
                'group' => $meta['group'],
                'mode' => $meta['mode'],
                'symbolic' => $this->octalToSymbolic((string) $meta['mode'], (string) ($meta['type'] ?? 'f')),
                'desc' => $meta['desc'] ?? '',
                'test_user' => $testUser,
                'access' => $this->evaluateLinuxUserAccess($vfs, $testUser, $p),
            ];
        }

        $passedCount = (int) ! empty($vfs['db_conf_secured'])
            + (int) ! empty($vfs['payroll_secured'])
            + (int) ! empty($vfs['backup_script_secured'])
            + (int) ! empty($vfs['web_index_secured'])
            + (int) ! empty($vfs['audit_dir_secured']);

        return [
            'linux_vfs_lab' => $vfs,
            'files' => $accessMatrix,
            'score_percent' => (int) round(($passedCount / 5) * 100),
            'all_secured' => $passedCount === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-37: Windows Security and Group Policy (Strictly simulated — NEVER modifies real Windows registry/policies).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleWindowsGpoLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['windows_gpo_lab'] ?? ($simData['initial_simulation_flags']['windows_gpo_lab'] ?? [
            'password_policy_hardened' => false,
            'lockout_policy_hardened' => false,
            'screen_lock_enforced' => false,
            'audit_policy_enabled' => false,
            'usb_restricted' => false,
            'firewall_enabled' => false,
            'auto_updates_enabled' => false,
            'workstation_groups' => [
                'Finance_Workstations' => [],
                'HR_Workstations' => [],
                'Lab_Workstations' => [],
            ],
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $policyLabels = [
            'password_policy_hardened' => 'Password Policy (Min 12 chars + Complexity + 90d Max Age)',
            'lockout_policy_hardened' => 'Account Lockout Policy (5 invalid attempts / 15m lockout)',
            'screen_lock_enforced' => 'Interactive Screen Lock (10 min idle timeout)',
            'audit_policy_enabled' => 'Advanced Audit Policy (Logon, Lockout & Privilege Use)',
            'usb_restricted' => 'Removable Storage Restriction (Block Unauthorized USB Write/Exec)',
            'firewall_enabled' => 'Windows Defender Firewall (Domain/Private/Public ON)',
            'auto_updates_enabled' => 'Windows Update Policy (Auto-Install Critical Security Patches)',
        ];

        $summary = 'Inspected simulated Windows Local Security Policy & Workstation Groups.';

        if ($action === 'apply_policy') {
            $key = (string) ($params['policy_key'] ?? '');
            $group = (string) ($params['workstation_group'] ?? 'ALL');
            $enabled = (bool) ($params['enabled'] ?? true);

            if (! isset($policyLabels[$key])) {
                return ['error' => true, 'summary' => "Unknown Windows policy '{$key}'.", 'windows_gpo_lab' => $cfg];
            }

            $cfg[$key] = $enabled;
            $groupsToUpdate = $group === 'ALL' ? array_keys($cfg['workstation_groups']) : [$group];
            foreach ($groupsToUpdate as $g) {
                if (! isset($cfg['workstation_groups'][$g])) {
                    continue;
                }
                $list = $cfg['workstation_groups'][$g];
                if ($enabled && ! in_array($key, $list, true)) {
                    $list[] = $key;
                } elseif (! $enabled) {
                    $list = array_values(array_filter($list, fn ($p) => $p !== $key));
                }
                $cfg['workstation_groups'][$g] = $list;
            }
            $summary = ($enabled ? 'Enforced ' : 'Removed ').$policyLabels[$key]." on {$group} (gpupdate /force simulated).";
        }

        if ($state !== null) {
            $flags['windows_gpo_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $keys = array_keys($policyLabels);
        $passed = count(array_filter($keys, fn ($k) => ! empty($cfg[$k])));

        $eventLogs = [
            ['event_id' => 4625, 'source' => 'WS-FIN-01', 'severity' => ! empty($cfg['lockout_policy_hardened']) ? 'INFO' : 'ALERT', 'message' => ! empty($cfg['lockout_policy_hardened']) ? '5 failed logons triggered Account Lockout (Event 4740) for 15 minutes.' : '38 failed password attempts permitted — Account Lockout Threshold is 0 (Disabled)!'],
            ['event_id' => 6416, 'source' => 'WS-HR-02', 'severity' => ! empty($cfg['usb_restricted']) ? 'INFO' : 'ALERT', 'message' => ! empty($cfg['usb_restricted']) ? 'Unauthorized USB mass-storage device blocked by Removable Storage GPO.' : 'Unapproved USB flash drive mounted with full read/write access!'],
            ['event_id' => 5025, 'source' => 'WS-LAB-03', 'severity' => ! empty($cfg['firewall_enabled']) ? 'INFO' : 'WARN', 'message' => ! empty($cfg['firewall_enabled']) ? 'Windows Defender Firewall active across Domain, Private & Public profiles.' : 'Windows Defender Firewall service is OFF on Lab Workstations!'],
        ];

        return [
            'windows_gpo_lab' => $cfg,
            'event_logs' => $eventLogs,
            'score_percent' => (int) round(($passed / count($keys)) * 100),
            'all_enforced' => $passed === count($keys),
            'summary' => $summary,
        ];
    }

    /**
     * LAB-38: Active Directory Security Fundamentals (Strictly simulated fictional domain corp.greg-hub.example).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleAdSecurityLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['ad_sec_lab'] ?? ($simData['initial_simulation_flags']['ad_sec_lab'] ?? [
            'objects' => [
                'j.former' => ['type' => 'user', 'ou' => 'OU=Finance', 'groups' => ['Finance_Users'], 'enabled' => true, 'inactive_days' => 185],
                't.intern' => ['type' => 'user', 'ou' => 'OU=Internship', 'groups' => ['Domain Admins', 'Helpdesk_Operators'], 'enabled' => true, 'inactive_days' => 2],
                'svc_backup' => ['type' => 'service', 'ou' => 'OU=IT_Services', 'groups' => ['Domain Admins', 'Backup_Operators'], 'enabled' => true, 'inactive_days' => 1],
                'WS-FIN-09' => ['type' => 'computer', 'ou' => 'CN=Computers', 'groups' => ['Domain Computers'], 'enabled' => true, 'inactive_days' => 0],
            ],
            'gpo_links' => [
                'OU=Workstations' => ['Legacy_Weak_Auth_GPO'],
                'OU=Domain_Controllers' => [],
            ],
            'inactive_account_disabled' => false,
            'intern_removed_domain_admin' => false,
            'service_acct_least_priv' => false,
            'workstation_ou_organized' => false,
            'gpo_links_remediated' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected Active Directory OUs, groups, GPO links & auth logs for corp.greg-hub.example.';

        if ($action === 'move_object_ou') {
            $obj = (string) ($params['object_id'] ?? '');
            $ou = (string) ($params['target_ou'] ?? '');
            if (isset($cfg['objects'][$obj]) && $ou !== '') {
                $cfg['objects'][$obj]['ou'] = $ou;
                $summary = "Moved AD object '{$obj}' into {$ou}.";
            }
        } elseif ($action === 'set_object_enabled') {
            $obj = (string) ($params['object_id'] ?? '');
            $enabled = (bool) ($params['enabled'] ?? false);
            if (isset($cfg['objects'][$obj])) {
                $cfg['objects'][$obj]['enabled'] = $enabled;
                $summary = ($enabled ? 'Enabled' : 'Disabled')." AD account '{$obj}'.";
            }
        } elseif ($action === 'update_group') {
            $obj = (string) ($params['object_id'] ?? '');
            $group = (string) ($params['group'] ?? '');
            $member = (bool) ($params['member'] ?? false);
            if (isset($cfg['objects'][$obj]) && $group !== '') {
                $list = $cfg['objects'][$obj]['groups'] ?? [];
                if ($member && ! in_array($group, $list, true)) {
                    $list[] = $group;
                } elseif (! $member) {
                    $list = array_values(array_filter($list, fn ($g) => $g !== $group));
                }
                $cfg['objects'][$obj]['groups'] = $list;
                $summary = ($member ? 'Added ' : 'Removed ')."{$obj} ".($member ? 'to' : 'from')." AD group '{$group}'.";
            }
        } elseif ($action === 'update_gpo_link') {
            $ou = (string) ($params['ou'] ?? '');
            $gpo = (string) ($params['gpo'] ?? '');
            $linked = (bool) ($params['linked'] ?? true);
            if (isset($cfg['gpo_links'][$ou]) && $gpo !== '') {
                $list = $cfg['gpo_links'][$ou];
                if ($linked && ! in_array($gpo, $list, true)) {
                    $list[] = $gpo;
                } elseif (! $linked) {
                    $list = array_values(array_filter($list, fn ($x) => $x !== $gpo));
                }
                $cfg['gpo_links'][$ou] = $list;
                $summary = ($linked ? 'Linked ' : 'Unlinked ')."{$gpo} on {$ou}.";
            }
        }

        // Recompute deterministic AD security flags
        $jf = $cfg['objects']['j.former'] ?? [];
        $cfg['inactive_account_disabled'] = empty($jf['enabled']) && ($jf['ou'] ?? '') === 'OU=Disabled_Accounts';

        $ti = $cfg['objects']['t.intern'] ?? [];
        $cfg['intern_removed_domain_admin'] = ! in_array('Domain Admins', $ti['groups'] ?? [], true);

        $sb = $cfg['objects']['svc_backup'] ?? [];
        $cfg['service_acct_least_priv'] = ! in_array('Domain Admins', $sb['groups'] ?? [], true)
            && in_array('Backup_Operators', $sb['groups'] ?? [], true);

        $ws = $cfg['objects']['WS-FIN-09'] ?? [];
        $cfg['workstation_ou_organized'] = ($ws['ou'] ?? '') === 'OU=Workstations';

        $wsGpos = $cfg['gpo_links']['OU=Workstations'] ?? [];
        $dcGpos = $cfg['gpo_links']['OU=Domain_Controllers'] ?? [];
        $cfg['gpo_links_remediated'] = ! in_array('Legacy_Weak_Auth_GPO', $wsGpos, true)
            && in_array('Baseline_Workstation_GPO', $wsGpos, true)
            && in_array('Tier0_Admin_Hardening_GPO', $dcGpos, true);

        if ($state !== null) {
            $flags['ad_sec_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $passed = (int) $cfg['inactive_account_disabled']
            + (int) $cfg['intern_removed_domain_admin']
            + (int) $cfg['service_acct_least_priv']
            + (int) $cfg['workstation_ou_organized']
            + (int) $cfg['gpo_links_remediated'];

        $authLogs = [
            ['timestamp' => '2026-12-04 15:20:04', 'event' => '4624/4672', 'status' => $cfg['intern_removed_domain_admin'] ? 'CLEAN' : 'ALERT', 'detail' => $cfg['intern_removed_domain_admin'] ? 't.intern granted standard non-Domain-Admin token.' : 'ALERT: Intern account t.intern assigned Special Privileges (Domain Admins)!'],
            ['timestamp' => '2026-12-04 15:20:19', 'event' => '4768', 'status' => $cfg['inactive_account_disabled'] ? 'CLEAN' : 'ALERT', 'detail' => $cfg['inactive_account_disabled'] ? 'Kerberos TGT rejected for disabled account j.former (OU=Disabled_Accounts).' : 'ALERT: Stale account j.former (185d inactive) remains enabled in OU=Finance!'],
            ['timestamp' => '2026-12-04 15:20:42', 'event' => 'GPO-APPLY', 'status' => ($cfg['workstation_ou_organized'] && $cfg['gpo_links_remediated']) ? 'CLEAN' : 'WARN', 'detail' => ($cfg['workstation_ou_organized'] && $cfg['gpo_links_remediated']) ? 'WS-FIN-09 received Baseline_Workstation_GPO; DC-01 enforced Tier0_Admin_Hardening_GPO.' : 'WARN: WS-FIN-09 in default CN=Computers or Legacy_Weak_Auth_GPO still linked!'],
        ];

        return [
            'ad_sec_lab' => $cfg,
            'auth_logs' => $authLogs,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_remediated' => $passed === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-39: Public Key Infrastructure and Certificate Management (Training-only certs — NEVER modifies host trust store).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handlePkiCertLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['pki_lab'] ?? ($simData['initial_simulation_flags']['pki_lab'] ?? [
            'chain_root_linked' => false,
            'chain_intermediate_linked' => false,
            'chain_server_linked' => false,
            'legacy_expired_replaced' => false,
            'vpn_revoked_replaced' => false,
            'mail_mismatch_replaced' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected X.509 training certificates and simulated browser trust store.';

        if ($action === 'assemble_chain') {
            $slot = (string) ($params['slot'] ?? '');
            $card = (string) ($params['card'] ?? '');
            $expected = [
                'root_slot' => ['card' => 'root_ca_cert', 'flag' => 'chain_root_linked', 'label' => 'GregCorp Root CA G1 (Trust Anchor)'],
                'intermediate_slot' => ['card' => 'intermediate_ca_cert', 'flag' => 'chain_intermediate_linked', 'label' => 'GregCorp Issuing CA 2026 (Signed by Root CA)'],
                'leaf_slot' => ['card' => 'server_leaf_cert', 'flag' => 'chain_server_linked', 'label' => 'portal.greg-corp.example Leaf Certificate'],
            ];
            if (! isset($expected[$slot])) {
                return ['error' => true, 'summary' => "Unknown certificate chain slot '{$slot}'.", 'pki_lab' => $cfg];
            }
            if ($card !== '' && $card !== $expected[$slot]['card']) {
                return [
                    'error' => true,
                    'mismatch' => true,
                    'summary' => "Certificate '{$card}' cannot be placed in '{$slot}'. Expected '{$expected[$slot]['card']}'.",
                    'pki_lab' => $cfg,
                ];
            }
            $cfg[$expected[$slot]['flag']] = true;
            $summary = 'Assembled '.$expected[$slot]['label'].' into simulated trust chain.';
        } elseif ($action === 'replace_cert') {
            $certId = (string) ($params['cert_id'] ?? '');
            if ($certId === 'legacy.greg-corp.example') {
                $cfg['legacy_expired_replaced'] = true;
                $summary = 'Renewed & replaced expired training certificate for legacy.greg-corp.example (Valid until 2028-12-04).';
            } elseif ($certId === 'vpn.greg-corp.example') {
                $cfg['vpn_revoked_replaced'] = true;
                $summary = 'Generated new keypair/CSR and issued fresh unrevoked training certificate for vpn.greg-corp.example.';
            } elseif ($certId === 'mail.greg-corp.example') {
                $cfg['mail_mismatch_replaced'] = true;
                $summary = 'Re-issued certificate with matching SAN=DNS:mail.greg-corp.example.';
            }
        }

        if ($state !== null) {
            $flags['pki_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $chainReady = ! empty($cfg['chain_root_linked'])
            && ! empty($cfg['chain_intermediate_linked'])
            && ! empty($cfg['chain_server_linked']);

        $certs = [
            [
                'id' => 'portal.greg-corp.example',
                'subject' => 'CN=portal.greg-corp.example',
                'san' => 'DNS:portal.greg-corp.example',
                'issuer' => 'CN=GregCorp Issuing CA 2026',
                'not_before' => '2026-01-01',
                'not_after' => '2027-12-31',
                'revocation' => 'GOOD (OCSP)',
                'trust_status' => $chainReady ? 'TRUSTED' : 'UNTRUSTED_INCOMPLETE_CHAIN',
                'issue' => $chainReady ? 'None — Full chain verified to GregCorp Root CA G1' : 'Incomplete chain — assemble Root -> Intermediate -> Leaf in Trust Store',
                'valid' => $chainReady,
            ],
            [
                'id' => 'legacy.greg-corp.example',
                'subject' => 'CN=legacy.greg-corp.example',
                'san' => 'DNS:legacy.greg-corp.example',
                'issuer' => 'CN=GregCorp Issuing CA 2026',
                'not_before' => ! empty($cfg['legacy_expired_replaced']) ? '2026-12-04' : '2022-05-01',
                'not_after' => ! empty($cfg['legacy_expired_replaced']) ? '2028-12-04' : '2024-05-01',
                'revocation' => 'GOOD (OCSP)',
                'trust_status' => (! empty($cfg['legacy_expired_replaced']) && $chainReady) ? 'TRUSTED' : (! empty($cfg['legacy_expired_replaced']) ? 'NEEDS_CHAIN' : 'EXPIRED'),
                'issue' => ! empty($cfg['legacy_expired_replaced']) ? 'Replaced with valid training cert' : 'CERT_DATE_INVALID — Expired on 2024-05-01',
                'valid' => ! empty($cfg['legacy_expired_replaced']) && $chainReady,
            ],
            [
                'id' => 'vpn.greg-corp.example',
                'subject' => 'CN=vpn.greg-corp.example',
                'san' => 'DNS:vpn.greg-corp.example',
                'issuer' => 'CN=GregCorp Issuing CA 2026',
                'not_before' => '2026-06-01',
                'not_after' => '2028-06-01',
                'revocation' => ! empty($cfg['vpn_revoked_replaced']) ? 'GOOD (OCSP)' : 'REVOKED (CRL Reason: keyCompromise)',
                'trust_status' => (! empty($cfg['vpn_revoked_replaced']) && $chainReady) ? 'TRUSTED' : (! empty($cfg['vpn_revoked_replaced']) ? 'NEEDS_CHAIN' : 'REVOKED'),
                'issue' => ! empty($cfg['vpn_revoked_replaced']) ? 'Key rotated & fresh cert issued' : 'CERT_REVOKED — Private key compromised; listed in Issuing CA CRL',
                'valid' => ! empty($cfg['vpn_revoked_replaced']) && $chainReady,
            ],
            [
                'id' => 'mail.greg-corp.example',
                'subject' => ! empty($cfg['mail_mismatch_replaced']) ? 'CN=mail.greg-corp.example' : 'CN=cdn.other-site.example',
                'san' => ! empty($cfg['mail_mismatch_replaced']) ? 'DNS:mail.greg-corp.example' : 'DNS:cdn.other-site.example',
                'issuer' => 'CN=GregCorp Issuing CA 2026',
                'not_before' => '2026-03-01',
                'not_after' => '2028-03-01',
                'revocation' => 'GOOD (OCSP)',
                'trust_status' => (! empty($cfg['mail_mismatch_replaced']) && $chainReady) ? 'TRUSTED' : (! empty($cfg['mail_mismatch_replaced']) ? 'NEEDS_CHAIN' : 'HOSTNAME_MISMATCH'),
                'issue' => ! empty($cfg['mail_mismatch_replaced']) ? 'Re-issued with matching SAN' : 'SSL_ERROR_BAD_CERT_DOMAIN — SAN cdn.other-site.example does not match mail.greg-corp.example',
                'valid' => ! empty($cfg['mail_mismatch_replaced']) && $chainReady,
            ],
        ];

        $selectedId = (string) ($params['cert_id'] ?? 'portal.greg-corp.example');
        $selectedCert = collect($certs)->firstWhere('id', $selectedId) ?? $certs[0];
        $opensslOutput = implode("\n", [
            'Certificate (Greg & Co. Simulated OpenSSL X.509 Console — Training Only):',
            '    Data:',
            '        Version: 3 (0x2)',
            '        Signature Algorithm: sha256WithRSAEncryption',
            "        Issuer: O=Greg & Co. ICT Hub, {$selectedCert['issuer']}",
            '        Validity',
            "            Not Before: {$selectedCert['not_before']} 00:00:00 GMT",
            "            Not After : {$selectedCert['not_after']} 23:59:59 GMT",
            "        Subject: O=Greg & Co. ICT Hub, {$selectedCert['subject']}",
            '        X509v3 Subject Alternative Name:',
            "            {$selectedCert['san']}",
            "        OCSP/CRL Status: {$selectedCert['revocation']}",
            '    Verify return code: '.($selectedCert['valid'] ? '0 (ok — Trusted Chain)' : "21 ({$selectedCert['trust_status']})"),
        ]);

        $passedCount = count(array_filter($cfg));

        return [
            'pki_lab' => $cfg,
            'chain_ready' => $chainReady,
            'certificates' => $certs,
            'openssl_output' => $opensslOutput,
            'score_percent' => (int) round(($passedCount / 6) * 100),
            'all_verified' => $passedCount === 6,
            'summary' => $summary,
        ];
    }
}
