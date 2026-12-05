<?php

namespace App\Services\CyberChef;

use Illuminate\Support\Facades\File;

class CyberChefSampleGenerator
{
    /**
     * Base storage directory for harmless local CyberChef training artifacts.
     */
    public function storagePath(string $relative = ''): string
    {
        $base = storage_path('app/cyberchef-samples');

        return $relative !== '' ? $base.DIRECTORY_SEPARATOR.$relative : $base;
    }

    /**
     * Deterministically generate all harmless local binary and text sample files
     * and return metadata with exact computed MD5, SHA-256, and SHA-512 checksums.
     *
     * @return array<string, array<string, mixed>>
     */
    public function ensureSamplesExist(): array
    {
        $dir = $this->storagePath();
        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        $definitions = $this->sampleBinaryDefinitions();
        $manifest = [];

        foreach ($definitions as $key => $def) {
            $fullPath = $this->storagePath($def['filename']);
            $bytes = $def['bytes'];

            if (! File::exists($fullPath) || File::get($fullPath) !== $bytes) {
                File::put($fullPath, $bytes);
            }

            $manifest[$key] = [
                'key' => $key,
                'filename' => $def['filename'],
                'label' => $def['label'],
                'exercise_code' => $def['exercise_code'],
                'declared_type' => $def['declared_type'],
                'actual_type' => $def['actual_type'],
                'mime_type' => $def['mime_type'],
                'is_binary' => $def['is_binary'],
                'size_bytes' => strlen($bytes),
                'md5' => hash('md5', $bytes),
                'sha256' => hash('sha256', $bytes),
                'sha512' => hash('sha512', $bytes),
                'magic_hex' => strtoupper(bin2hex(substr($bytes, 0, 12))),
                'content_utf8' => $def['is_binary'] ? null : $bytes,
                'content_base64' => base64_encode($bytes),
                'content_hex' => strtoupper(bin2hex($bytes)),
            ];
        }

        return $manifest;
    }

    /**
     * Read raw bytes for an allow-listed sample key.
     *
     * @return array<string, mixed>|null
     */
    public function getSample(string $key): ?array
    {
        $all = $this->ensureSamplesExist();

        return $all[$key] ?? null;
    }

    /**
     * Harmless, 100% synthetic local sample payloads with real file signatures.
     *
     * @return array<string, array<string, mixed>>
     */
    private function sampleBinaryDefinitions(): array
    {
        // Valid 1x1 transparent PNG (harmless, real 89 50 4E 47 0D 0A 1A 0A signature)
        $validPng = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==',
            true
        );

        // Minimal valid harmless JPEG container (FF D8 FF E0 JFIF ... FF D9)
        $validJpeg = hex2bin(
            'FFD8FFE000104A46494600010101004800480000'
            .'FFFE002947726567202620436F2E2043796265724C61622053796E746865746963204A5045472053616D706C65'
            .'FFDB004300080606070605080707070909080A0C140D0C0B0B0C1912130F141D1A1F1E1D1A1C1C20242E2720222C231C1C2837292C30313434341F27393D38323C2E333432'
            .'FFC0000B080001000101011100FFC40014000100000000000000000000000000000009'
            .'FFDA0008010100003F00D2CF20FFD9'
        );

        // Minimal valid harmless PDF 1.4 (%PDF-1.4 -> 25 50 44 46 2D 31 2E 34)
        $validPdf = "%PDF-1.4\n"
            ."% Greg & Co. CyberLab Harmless Synthetic Training Document\n"
            ."1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n"
            ."2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n"
            ."3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 300 144] >> endobj\n"
            ."%%EOF\n";

        // Minimal harmless ZIP header (50 4B 03 04) containing synthetic text marker
        $validZip = "PK\x03\x04\x14\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x0B\x00\x00\x00readme.txtGregLabSafePK\x05\x06\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00\x00";

        $cc07PolicyOriginal = "GREG & CO. ICT HUB — ACCESS CONTROL BASELINE v2.1\n"
            ."Policy-ID: GCH-POL-2026-07\n"
            ."MFA-Required: TRUE\n"
            ."Max-Failed-Logins: 5\n"
            ."Audit-Retention-Days: 365\n";

        // Single subtle character modification ("5" -> "9") demonstrating hash avalanche
        $cc07PolicyTampered = "GREG & CO. ICT HUB — ACCESS CONTROL BASELINE v2.1\n"
            ."Policy-ID: GCH-POL-2026-07\n"
            ."MFA-Required: TRUE\n"
            ."Max-Failed-Logins: 9\n"
            ."Audit-Retention-Days: 365\n";

        $cc07BackupConfig = "GREG & CO. ICT HUB — BACKUP SCHEDULE\n"
            ."Schedule: DAILY-0200-UTC\n"
            ."Encryption: AES-256-GCM\n"
            ."Destination: vault.greg-corp.example\n";

        $cc12PlainText = "Greg & Co. CyberLab Harmless Text Sample\n"
            ."Classification: Training-Only\n"
            ."Note: Plain UTF-8 ASCII text contains no binary magic header.\n";

        $cc15EvidenceOriginal = "INCIDENT-2026-CC15 HARMLESS CONFIG SNAPSHOT\n"
            ."Host: srv-audit.greg-corp.example\n"
            ."Status: CLEAN_BASELINE\n"
            ."Approved-Port: 443\n";

        $cc15EvidenceAltered = "INCIDENT-2026-CC15 HARMLESS CONFIG SNAPSHOT\n"
            ."Host: srv-audit.greg-corp.example\n"
            ."Status: CLEAN_BASELINE\n"
            ."Approved-Port: 8443\n";

        return [
            'cc07_policy_original' => [
                'filename' => 'cc07_policy_original.txt',
                'label' => 'policy_baseline_v2.1.txt (Candidate File A)',
                'exercise_code' => 'CC-07',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc07PolicyOriginal,
            ],
            'cc07_policy_tampered' => [
                'filename' => 'cc07_policy_tampered.txt',
                'label' => 'policy_baseline_copy.txt (Candidate File B)',
                'exercise_code' => 'CC-07',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc07PolicyTampered,
            ],
            'cc07_backup_config' => [
                'filename' => 'cc07_backup_config.txt',
                'label' => 'backup_schedule.txt (Candidate File C)',
                'exercise_code' => 'CC-07',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc07BackupConfig,
            ],
            'cc12_sample_png' => [
                'filename' => 'cc12_diagram_icon.png',
                'label' => 'cc12_diagram_icon.png',
                'exercise_code' => 'CC-12',
                'declared_type' => 'PNG',
                'actual_type' => 'PNG Image (89 50 4E 47 0D 0A 1A 0A)',
                'mime_type' => 'image/png',
                'is_binary' => true,
                'bytes' => $validPng,
            ],
            'cc12_sample_jpeg' => [
                'filename' => 'cc12_badge_photo.jpg',
                'label' => 'cc12_badge_photo.jpg',
                'exercise_code' => 'CC-12',
                'declared_type' => 'JPEG',
                'actual_type' => 'JPEG Image (FF D8 FF E0)',
                'mime_type' => 'image/jpeg',
                'is_binary' => true,
                'bytes' => $validJpeg,
            ],
            'cc12_sample_pdf' => [
                'filename' => 'cc12_policy_brief.pdf',
                'label' => 'cc12_policy_brief.pdf',
                'exercise_code' => 'CC-12',
                'declared_type' => 'PDF',
                'actual_type' => 'PDF Document (25 50 44 46 2D)',
                'mime_type' => 'application/pdf',
                'is_binary' => true,
                'bytes' => $validPdf,
            ],
            'cc12_sample_text' => [
                'filename' => 'cc12_readme_notes.txt',
                'label' => 'cc12_readme_notes.txt',
                'exercise_code' => 'CC-12',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (ASCII/UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc12PlainText,
            ],
            'cc12_mismatched_jpg' => [
                'filename' => 'cc12_suspect_scan.jpg',
                'label' => 'cc12_suspect_scan.jpg (Investigate Extension!)',
                'exercise_code' => 'CC-12',
                'declared_type' => 'JPEG (.jpg)',
                'actual_type' => 'PDF Document (25 50 44 46 2D) — MISMATCHED EXTENSION',
                'mime_type' => 'application/octet-stream',
                'is_binary' => true,
                'bytes' => $validPdf,
            ],
            'cc12_mismatched_txt' => [
                'filename' => 'cc12_archive_log.txt',
                'label' => 'cc12_archive_log.txt (Investigate Extension!)',
                'exercise_code' => 'CC-12',
                'declared_type' => 'TXT (.txt)',
                'actual_type' => 'ZIP Archive (50 4B 03 04) — MISMATCHED EXTENSION',
                'mime_type' => 'application/octet-stream',
                'is_binary' => true,
                'bytes' => $validZip,
            ],
            'cc15_config_baseline' => [
                'filename' => 'cc15_config_baseline.txt',
                'label' => 'cc15_config_baseline.txt (Trusted Reference)',
                'exercise_code' => 'CC-15',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc15EvidenceOriginal,
            ],
            'cc15_config_recovered' => [
                'filename' => 'cc15_config_recovered.txt',
                'label' => 'cc15_config_recovered.txt (Recovered From Host)',
                'exercise_code' => 'CC-15',
                'declared_type' => 'TXT',
                'actual_type' => 'Plain Text (UTF-8)',
                'mime_type' => 'text/plain',
                'is_binary' => false,
                'bytes' => $cc15EvidenceAltered,
            ],
            'cc15_benign_attachment' => [
                'filename' => 'cc15_invoice_preview.txt',
                'label' => 'cc15_invoice_preview.txt (Suspect Attachment)',
                'exercise_code' => 'CC-15',
                'declared_type' => 'TXT (.txt)',
                'actual_type' => 'PNG Image (89 50 4E 47 0D 0A 1A 0A) — MISMATCHED EXTENSION',
                'mime_type' => 'application/octet-stream',
                'is_binary' => true,
                'bytes' => $validPng,
            ],
        ];
    }
}
