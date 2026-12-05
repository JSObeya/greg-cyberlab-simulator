<?php

namespace App\Services\Lms;

use App\Models\Course;
use App\Models\Lms\LmsCertificate;
use App\Models\SystemSetting;
use App\Models\Trainee;
use App\Services\AuditService;
use Illuminate\Support\Str;

class LmsCertificateService
{
    public function issue(
        Trainee $trainee,
        ?Course $course,
        string $certificateType,
        string $title,
        int $issuerUserId,
        ?string $signatoryName = null,
        ?string $signatoryTitle = null
    ): LmsCertificate {
        $trainee->loadMissing('user');
        $number = 'GCH-CERT-'.now()->format('Y').'-'.strtoupper(Str::random(6));
        $token = Str::random(32);

        $accreditation = SystemSetting::getValue(
            'lms_certificate_accreditation_notice',
            'Institutional Completion & Practical Competency Certificate — Issued by Greg & Co. ICT Hub (Non-Accredited unless explicitly authorized).'
        );

        $cert = LmsCertificate::create([
            'certificate_number' => $number,
            'verification_token' => $token,
            'trainee_id' => $trainee->id,
            'course_id' => $course?->id,
            'certificate_type' => $certificateType,
            'title' => $title,
            'trainee_name_snapshot' => $trainee->user?->name ?? 'Trainee',
            'course_title_snapshot' => $course?->title ?? $title,
            'signatory_name' => $signatoryName ?: SystemSetting::getValue('lms_signatory_name', 'Director of Cybersecurity Training'),
            'signatory_title' => $signatoryTitle ?: SystemSetting::getValue('lms_signatory_title', 'Greg & Co. ICT Hub'),
            'accreditation_notice' => $accreditation,
            'issued_at' => now(),
            'issued_by' => $issuerUserId,
            'status' => 'active',
            'audit_history_json' => [
                ['action' => 'issued', 'by_user_id' => $issuerUserId, 'at' => now()->toIso8601String(), 'note' => "Issued certificate {$number}"],
            ],
        ]);

        AuditService::record('lms.certificate.issued', 'LmsCertificate', $cert->id, ['certificate_number' => $number], $issuerUserId);

        return $cert;
    }

    public function revoke(LmsCertificate $cert, string $reason, int $actorUserId): LmsCertificate
    {
        $history = $cert->audit_history_json ?? [];
        $history[] = ['action' => 'revoked', 'by_user_id' => $actorUserId, 'at' => now()->toIso8601String(), 'reason' => $reason];

        $cert->update([
            'status' => 'revoked',
            'revocation_reason' => $reason,
            'revoked_by' => $actorUserId,
            'revoked_at' => now(),
            'audit_history_json' => $history,
        ]);

        AuditService::record('lms.certificate.revoked', 'LmsCertificate', $cert->id, ['reason' => $reason], $actorUserId);

        return $cert->fresh();
    }

    public function replace(LmsCertificate $oldCert, string $reason, int $actorUserId): LmsCertificate
    {
        $oldCert->loadMissing(['trainee.user', 'course']);
        $replacement = $this->issue(
            $oldCert->trainee,
            $oldCert->course,
            $oldCert->certificate_type,
            $oldCert->title,
            $actorUserId,
            $oldCert->signatory_name,
            $oldCert->signatory_title
        );

        $history = $oldCert->audit_history_json ?? [];
        $history[] = [
            'action' => 'replaced',
            'by_user_id' => $actorUserId,
            'at' => now()->toIso8601String(),
            'reason' => $reason,
            'replacement_number' => $replacement->certificate_number,
        ];

        $oldCert->update([
            'status' => 'replaced',
            'revocation_reason' => $reason,
            'revoked_by' => $actorUserId,
            'revoked_at' => now(),
            'replaced_by_id' => $replacement->id,
            'audit_history_json' => $history,
        ]);

        AuditService::record('lms.certificate.replaced', 'LmsCertificate', $oldCert->id, [
            'reason' => $reason,
            'replacement_id' => $replacement->id,
        ], $actorUserId);

        return $replacement;
    }

    /**
     * Generate a 100% offline deterministic SVG verification QR-style matrix (zero external CDN calls).
     */
    public function buildOfflineQrSvg(string $verificationUrl): string
    {
        $hash = hash('sha256', $verificationUrl);
        $size = 15;
        $cell = 8;
        $dim = $size * $cell;
        $rects = '';

        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                $isFinder = ($r < 4 && $c < 4) || ($r < 4 && $c >= $size - 4) || ($r >= $size - 4 && $c < 4);
                $idx = ($r * $size + $c) % 64;
                $bit = hexdec($hash[$idx]) % 2 === 1;
                if ($isFinder || $bit) {
                    $x = $c * $cell;
                    $y = $r * $cell;
                    $rects .= "<rect x=\"{$x}\" y=\"{$y}\" width=\"{$cell}\" height=\"{$cell}\" fill=\"#0f172a\"/>";
                }
            }
        }

        return "<svg xmlns=\"http://www.w3.org/2000/svg\" viewBox=\"0 0 {$dim} {$dim}\" width=\"120\" height=\"120\"><rect width=\"{$dim}\" height=\"{$dim}\" fill=\"#ffffff\"/>{$rects}</svg>";
    }
}
