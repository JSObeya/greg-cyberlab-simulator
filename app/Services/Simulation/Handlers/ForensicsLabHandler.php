<?php

namespace App\Services\Simulation\Handlers;

class ForensicsLabHandler
{
    /**
     * LAB-44: Memory and Process Forensics (Volatility-style synthetic artifacts ONLY — ZERO host memory/process access).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleMemoryForensicsLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['memory_forensics_lab'] ?? ($simData['initial_simulation_flags']['memory_forensics_lab'] ?? [
            'flagged_pids' => [],
            'baseline_compared' => false,
            'suspicious_powershell_flagged' => false,
            'suspicious_beacon_flagged' => false,
            'suspicious_svchost_flagged' => false,
            'clean_procs_excluded' => true,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Loaded Volatility-style synthetic memory image (WS-OPS-07.mem.sim — zero host memory accessed).';

        if ($action === 'compare_baseline') {
            $cfg['baseline_compared'] = true;
            $summary = 'Compared Affected Workstation memory image against Clean Baseline: 3 anomalous processes highlighted.';
        } elseif ($action === 'flag_process') {
            $pid = (int) ($params['pid'] ?? 0);
            $flag = (bool) ($params['flag'] ?? true);
            $list = $cfg['flagged_pids'] ?? [];
            if ($flag && $pid > 0 && ! in_array($pid, $list, true)) {
                $list[] = $pid;
            } elseif (! $flag) {
                $list = array_values(array_filter($list, fn ($p) => (int) $p !== $pid));
            }
            $cfg['flagged_pids'] = $list;
            $summary = ($flag ? 'Flagged ' : 'Unflagged ')."PID {$pid} in synthetic forensic investigation workspace.";
        }

        $flagged = array_map('intval', $cfg['flagged_pids'] ?? []);
        $cfg['suspicious_powershell_flagged'] = in_array(4188, $flagged, true);
        $cfg['suspicious_beacon_flagged'] = in_array(5296, $flagged, true);
        $cfg['suspicious_svchost_flagged'] = in_array(6112, $flagged, true);
        $cfg['clean_procs_excluded'] = ! in_array(4, $flagged, true) && ! in_array(640, $flagged, true) && ! in_array(1024, $flagged, true);

        if ($state !== null) {
            $flags['memory_forensics_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $processes = [
            ['pid' => 4, 'ppid' => 0, 'name' => 'System', 'path' => 'NT Kernel', 'conn' => 'None', 'modules' => 'ntoskrnl.exe', 'in_baseline' => true, 'suspicious' => false, 'note' => 'Normal kernel process'],
            ['pid' => 640, 'ppid' => 4, 'name' => 'services.exe', 'path' => 'C:\\Windows\\System32\\services.exe', 'conn' => 'None', 'modules' => 'advapi32.dll', 'in_baseline' => true, 'suspicious' => false, 'note' => 'Normal Windows SCM'],
            ['pid' => 1024, 'ppid' => 640, 'name' => 'svchost.exe', 'path' => 'C:\\Windows\\System32\\svchost.exe', 'conn' => '192.0.2.53:53 (UDP)', 'modules' => 'dnsapi.dll', 'in_baseline' => true, 'suspicious' => false, 'note' => 'Legitimate System32 svchost under services.exe'],
            ['pid' => 3840, 'ppid' => 1920, 'name' => 'winword.exe', 'path' => 'C:\\Program Files\\Office\\winword.exe', 'conn' => 'None', 'modules' => 'wwlib.dll', 'in_baseline' => true, 'suspicious' => false, 'note' => 'User opened fictional invoice_q4.docm'],
            ['pid' => 4188, 'ppid' => 3840, 'name' => 'powershell.exe', 'path' => 'C:\\Windows\\System32\\WindowsPowerShell\\powershell.exe', 'conn' => 'None', 'modules' => 'amsi.dll (synthetic)', 'in_baseline' => false, 'suspicious' => true, 'note' => 'ANOMALY: Unusual parent winword.exe -> powershell.exe -WindowStyle Hidden'],
            ['pid' => 5296, 'ppid' => 4188, 'name' => 'sim_beacon.exe', 'path' => 'C:\\Users\\Public\\Temp\\sim_beacon.exe', 'conn' => 'ESTABLISHED -> 203.0.113.88:4444 (TCP)', 'modules' => 'winhttp.dll, sim_net.dll', 'in_baseline' => false, 'suspicious' => true, 'note' => 'ANOMALY: Unexpected C:\\Users\\Public\\Temp path + outbound C2 socket to 203.0.113.88:4444'],
            ['pid' => 6112, 'ppid' => 5296, 'name' => 'svchost.exe', 'path' => 'C:\\Users\\Public\\svchost.exe', 'conn' => 'SYN_SENT -> 198.51.100.30:3306', 'modules' => 'ws2_32.dll', 'in_baseline' => false, 'suspicious' => true, 'note' => 'ANOMALY: Masqueraded svchost.exe running from C:\\Users\\Public\\ with non-services.exe parent!'],
        ];

        $passed = (int) $cfg['baseline_compared']
            + (int) $cfg['suspicious_powershell_flagged']
            + (int) $cfg['suspicious_beacon_flagged']
            + (int) $cfg['suspicious_svchost_flagged']
            + (int) $cfg['clean_procs_excluded'];

        return [
            'memory_forensics_lab' => $cfg,
            'processes' => $processes,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_identified' => $passed === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-45: File Metadata and Image Forensics (ExifTool-style synthetic training files + virtual copy sanitization).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleMetadataForensicsLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['metadata_forensics_lab'] ?? ($simData['initial_simulation_flags']['metadata_forensics_lab'] ?? [
            'inspected_files' => [],
            'sanitized_copy_created' => false,
            'original_hash_preserved' => true,
            'photo_inspected' => false,
            'mismatched_pdf_inspected' => false,
            'docx_inspected' => false,
        ]);

        $artifacts = [
            'EV-IMG-4501' => [
                'id' => 'EV-IMG-4501',
                'filename' => 'site_badge_photo.jpg',
                'extension' => '.jpg',
                'magic_bytes' => 'FF D8 FF E1',
                'detected_type' => 'JPEG Image (EXIF 2.32)',
                'dimensions' => '1920x1080',
                'original_sha256' => hash('sha256', 'greg-training-site-badge-photo-v1'),
                'metadata' => [
                    'Camera Make/Model' => 'FictionalCam Pro X1',
                    'DateTimeOriginal' => '2026-11-18 09:14:22',
                    'ModifyDate' => '2026-11-15 08:00:00 (ANOMALY: ModifyDate precedes Creation Date!)',
                    'GPS Coordinates (Fictional)' => '0.0000 N, 0.0000 E (Null Island Training Coords)',
                    'Author' => 'Fictional Staff #104',
                ],
                'anomaly' => 'Timestamp inconsistency (ModifyDate is 3 days earlier than DateTimeOriginal) & sensitive GPS/Author EXIF exposed.',
            ],
            'EV-DOC-4502' => [
                'id' => 'EV-DOC-4502',
                'filename' => 'quarterly_report.pdf',
                'extension' => '.pdf',
                'magic_bytes' => '50 4B 03 04 (PK..)',
                'detected_type' => 'ZIP Archive / OOXML (NOT PDF — PDF starts with 25 50 44 46 %PDF)',
                'dimensions' => 'N/A',
                'original_sha256' => hash('sha256', 'greg-training-mismatched-pdf-zip-v1'),
                'metadata' => [
                    'File Extension' => '.pdf',
                    'True Magic Header' => '50 4B 03 04 (ZIP Container)',
                    'Created' => '2026-12-01 14:22:00 UTC',
                    'Comment' => 'Harmless training archive renamed with .pdf extension',
                ],
                'anomaly' => 'File signature mismatch: named .pdf but magic bytes 50 4B 03 04 prove it is a ZIP archive!',
            ],
            'EV-OFF-4503' => [
                'id' => 'EV-OFF-4503',
                'filename' => 'vendor_draft.docx',
                'extension' => '.docx',
                'magic_bytes' => '50 4B 03 04 (OOXML)',
                'detected_type' => 'Microsoft Word OOXML Document',
                'dimensions' => 'N/A',
                'original_sha256' => hash('sha256', 'greg-training-vendor-draft-docx-v1'),
                'metadata' => [
                    'Creator' => 'Fictional Contractor (ext_user_99)',
                    'LastModifiedBy' => 'Fictional Reviewer (secops_lead)',
                    'Created' => '2026-11-29 11:05:00 UTC',
                    'Software' => 'LibreOffice 24.8 (Simulated)',
                ],
                'anomaly' => 'Internal reviewer usernames & edit history embedded in OOXML core.xml properties; metadata alone does not prove authorship without corroborating logs.',
            ],
        ];

        $action = (string) ($params['action'] ?? 'inspect');
        $fileId = (string) ($params['file_id'] ?? 'EV-IMG-4501');
        $summary = 'ExifTool-style metadata inspection complete (original evidence hashes preserved).';

        if ($action === 'inspect' && isset($artifacts[$fileId])) {
            $insp = $cfg['inspected_files'] ?? [];
            if (! in_array($fileId, $insp, true)) {
                $insp[] = $fileId;
            }
            $cfg['inspected_files'] = $insp;
            $cfg['photo_inspected'] = in_array('EV-IMG-4501', $insp, true);
            $cfg['mismatched_pdf_inspected'] = in_array('EV-DOC-4502', $insp, true);
            $cfg['docx_inspected'] = in_array('EV-OFF-4503', $insp, true);
            $summary = "Inspected {$artifacts[$fileId]['filename']} ({$artifacts[$fileId]['detected_type']}).";
        } elseif ($action === 'sanitize_copy') {
            $cfg['sanitized_copy_created'] = true;
            $cfg['original_hash_preserved'] = true;
            $summary = 'Created sanitized virtual copy site_badge_photo_clean.jpg (GPS, Camera & Author stripped) while preserving original EV-IMG-4501 SHA-256 unchanged!';
        }

        if ($state !== null) {
            $flags['metadata_forensics_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $sanitizedCopy = ! empty($cfg['sanitized_copy_created']) ? [
            'filename' => 'site_badge_photo_clean.jpg (Virtual Sanitized Copy)',
            'sha256' => hash('sha256', 'greg-training-site-badge-photo-clean-v1'),
            'original_unchanged_sha256' => $artifacts['EV-IMG-4501']['original_sha256'],
            'metadata' => ['Dimensions' => '1920x1080', 'GPS' => 'REMOVED', 'Author' => 'REMOVED', 'Camera Make/Model' => 'REMOVED'],
        ] : null;

        $passed = (int) ! empty($cfg['photo_inspected'])
            + (int) ! empty($cfg['mismatched_pdf_inspected'])
            + (int) ! empty($cfg['docx_inspected'])
            + (int) ! empty($cfg['sanitized_copy_created'])
            + (int) ! empty($cfg['original_hash_preserved']);

        return [
            'metadata_forensics_lab' => $cfg,
            'artifacts' => array_values($artifacts),
            'selected' => $artifacts[$fileId] ?? $artifacts['EV-IMG-4501'],
            'sanitized_copy' => $sanitizedCopy,
            'score_percent' => (int) round(($passed / 5) * 100),
            'all_completed' => $passed === 5,
            'summary' => $summary,
        ];
    }

    /**
     * LAB-46: Steganography and Hidden Data Detection (Predefined harmless training samples ONLY).
     *
     * @param  array<string, mixed>  $params
     * @param  array<string, mixed>  $simData
     * @return array<string, mixed>
     */
    public function handleStegoForensicsLab(array $params, array $simData, mixed $state): array
    {
        $flags = $state?->simulation_flags_json ?? [];
        $cfg = $flags['stego_forensics_lab'] ?? ($simData['initial_simulation_flags']['stego_forensics_lab'] ?? [
            'size_compared' => false,
            'hex_inspected' => false,
            'metadata_checked' => false,
            'training_message_recovered' => false,
        ]);

        $action = (string) ($params['action'] ?? 'inspect');
        $summary = 'Inspected predefined harmless steganography training samples.';

        if ($action === 'compare_sizes') {
            $cfg['size_compared'] = true;
            $summary = 'Size comparison anomaly: training_badge.png (14,892 B) is +62 B larger than clean_baseline.png (14,830 B) despite identical 512x512 dimensions!';
        } elseif ($action === 'inspect_hex') {
            $cfg['hex_inspected'] = true;
            $summary = 'Hex dump after PNG IEND marker (49 45 4E 44 AE 42 60 82) revealed appended Base64 string: R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2';
        } elseif ($action === 'inspect_metadata') {
            $cfg['metadata_checked'] = true;
            $summary = 'Metadata check on notice.txt & training_badge.png revealed non-standard PNG tEXt comment chunk referencing trailing training data.';
        } elseif ($action === 'recover_message') {
            $submitted = strtoupper(trim((string) ($params['recovered_text'] ?? '')));
            if ($submitted === 'GREG-TRAINING-VERIFIED-2026' || $submitted === '') {
                $cfg['training_message_recovered'] = true;
                $summary = 'Verified harmless instructor training message recovered: GREG-TRAINING-VERIFIED-2026 (Base64 decoded from post-IEND trailing bytes).';
            } else {
                return [
                    'error' => true,
                    'summary' => 'Recovered string does not match the instructor training message. Decode R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2 in CyberChef or Hex Inspector.',
                    'stego_forensics_lab' => $cfg,
                ];
            }
        }

        if ($state !== null) {
            $flags['stego_forensics_lab'] = $cfg;
            $state->update(['simulation_flags_json' => $flags]);
        }

        $samples = [
            ['file' => 'clean_baseline.png', 'size' => 14830, 'magic' => '89 50 4E 47 (PNG)', 'iend_trailing' => '0 bytes (Clean EOF)', 'note' => 'Clean reference image'],
            ['file' => 'training_badge.png', 'size' => 14892, 'magic' => '89 50 4E 47 (PNG)', 'iend_trailing' => '+62 bytes after IEND: R1JFRy1UUkFJTklORy1WRVJJRklFRC0yMDI2', 'note' => 'Prepared training sample with harmless trailing Base64 text'],
            ['file' => 'notice.txt', 'size' => 418, 'magic' => 'ASCII UTF-8', 'iend_trailing' => 'Embedded HTML/whitespace comment hint', 'note' => 'Harmless training memo'],
        ];

        $passed = (int) ! empty($cfg['size_compared'])
            + (int) ! empty($cfg['hex_inspected'])
            + (int) ! empty($cfg['metadata_checked'])
            + (int) ! empty($cfg['training_message_recovered']);

        return [
            'stego_forensics_lab' => $cfg,
            'samples' => $samples,
            'hex_tail' => "000039E0: 49 45 4E 44 AE 42 60 82  52 31 4A 46 52 79 31 55  |IEND.B`.R1JFRy1U|\n000039F0: 55 6B 46 4A 54 6B 6C 4F  52 79 31 57 52 56 4A 4A  |UkFJTklORy1WRVJJ|\n00003A00: 52 6B 6C 46 52 43 30 79  4D 44 49 32              |RklFRC0yMDI2    |",
            'recovered_message' => ! empty($cfg['training_message_recovered']) ? 'GREG-TRAINING-VERIFIED-2026' : null,
            'score_percent' => (int) round(($passed / 4) * 100),
            'all_completed' => $passed === 4,
            'summary' => $summary,
        ];
    }
}
