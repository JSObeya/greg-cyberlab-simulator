<?php

namespace App\Services\Soc;

use App\Models\Soc\SocAssessment;
use App\Models\Soc\SocIncident;
use App\Models\Soc\SocSession;

class SocAssessmentService
{
    /**
     * Grade a trainee's Virtual SOC session out of 100 marks across the 7 required dimensions:
     * 1. Alert Triage (15)
     * 2. Evidence Correlation (15)
     * 3. Severity Justification (15)
     * 4. Incident Classification & MITRE Mapping (15)
     * 5. Containment Decisions (15)
     * 6. Recovery Verification (15)
     * 7. Report Quality & Handover (10)
     */
    public function evaluateSession(SocSession $session, ?int $assessorUserId = null, ?string $instructorFeedback = null): SocAssessment
    {
        $session->load(['scenario', 'alerts', 'incidents.notes', 'evidenceItems', 'detectionRules']);
        $scenario = $session->scenario;

        // 1. Alert Triage (15 marks)
        $alerts = $session->alerts;
        $triageScore = 0.0;
        if ($alerts->count() > 0) {
            $correctTriages = 0;
            foreach ($alerts as $al) {
                $isTp = (bool) $al->is_true_positive_ground_truth;
                $st = $al->triage_status;
                $hasJust = strlen(trim((string) $al->triage_justification)) >= 5;
                if ($isTp && in_array($st, ['true_positive', 'escalated', 'triaged'], true) && $hasJust) {
                    $correctTriages++;
                } elseif (! $isTp && in_array($st, ['false_positive', 'closed'], true) && $hasJust) {
                    $correctTriages++;
                }
            }
            $triageScore = round(($correctTriages / $alerts->count()) * 15, 2);
        }

        $primaryIncident = $session->incidents->sortByDesc('id')->first();

        // 2. Evidence Correlation (15 marks)
        $evidenceScore = 0.0;
        $evidenceCount = $session->evidenceItems->count();
        $linkedEventsCount = count($primaryIncident?->linked_event_ids_json ?? []);
        $linkedIocsCount = count($primaryIncident?->linked_indicator_ids_json ?? []);
        if ($evidenceCount >= 1) {
            $evidenceScore += min(6.0, $evidenceCount * 3.0);
        }
        if ($linkedEventsCount >= 1) {
            $evidenceScore += min(6.0, $linkedEventsCount * 3.0);
        }
        if ($linkedIocsCount >= 1) {
            $evidenceScore += 3.0;
        }
        $evidenceScore = min(15.0, round($evidenceScore, 2));

        // 3. Severity Justification (15 marks)
        $severityScore = 0.0;
        if ($primaryIncident) {
            $expectedSev = strtolower((string) $scenario->expected_severity);
            $givenSev = strtolower((string) $primaryIncident->severity);
            if ($expectedSev === $givenSev) {
                $severityScore += 8.0;
            } elseif (in_array($givenSev, ['medium', 'high', 'critical'], true)) {
                $severityScore += 4.0;
            }
            if (strlen(trim((string) $primaryIncident->severity_justification)) >= 15) {
                $severityScore += 7.0;
            }
        }

        // 4. Incident Classification & MITRE Mapping (15 marks)
        $classScore = 0.0;
        if ($primaryIncident) {
            $expectedClass = strtolower((string) $scenario->expected_classification);
            $givenClass = strtolower((string) $primaryIncident->classification);
            if ($givenClass === $expectedClass || str_contains($givenClass, $expectedClass) || str_contains($expectedClass, $givenClass)) {
                $classScore += 8.0;
            } elseif ($givenClass !== '') {
                $classScore += 3.0;
            }

            $expectedMitre = array_map('strtoupper', (array) ($scenario->expected_mitre_techniques_json ?? []));
            $mappedMitre = array_map('strtoupper', (array) ($primaryIncident->mapped_mitre_ids_json ?? []));
            if ($expectedMitre !== [] && count(array_intersect($expectedMitre, $mappedMitre)) > 0) {
                $ratio = count(array_intersect($expectedMitre, $mappedMitre)) / count($expectedMitre);
                $classScore += round(7.0 * min(1.0, $ratio), 2);
            } elseif ($mappedMitre !== []) {
                $classScore += 3.0;
            }
        }
        $classScore = min(15.0, round($classScore, 2));

        // 5. Containment Decisions (15 marks)
        $containmentScore = 0.0;
        $assetActionsCount = collect($session->asset_states_json ?? [])
            ->sum(fn ($st) => count($st['actions'] ?? []));
        if ($assetActionsCount >= 1) {
            $containmentScore += 6.0;
        }
        $stages = SocIncident::WORKFLOW_STAGES;
        $incIdx = $primaryIncident ? (int) array_search($primaryIncident->status, $stages, true) : -1;
        if ($incIdx >= 3 && strlen(trim((string) $primaryIncident?->containment_justification)) >= 10) {
            $containmentScore += 6.0;
        }
        if ($session->detectionRules->count() >= 1) {
            $containmentScore += 3.0;
        }
        $containmentScore = min(15.0, round($containmentScore, 2));

        // 6. Recovery Verification (15 marks)
        $recoveryScore = 0.0;
        if ($primaryIncident) {
            if ($incIdx >= 4 && strlen(trim((string) $primaryIncident->remediation_summary)) >= 10) {
                $recoveryScore += 5.0;
            }
            if ($incIdx >= 5 && strlen(trim((string) $primaryIncident->recovery_verification)) >= 10) {
                $recoveryScore += 7.0;
            }
            if ($incIdx >= 6) {
                $recoveryScore += 3.0;
            }
        }
        $recoveryScore = min(15.0, round($recoveryScore, 2));

        // 7. Report Quality & Analyst Handover (10 marks)
        $reportScore = 0.0;
        if ($primaryIncident && strlen(trim((string) $primaryIncident->closure_report)) >= 20) {
            $reportScore += 5.0;
        }
        if (($primaryIncident && strlen(trim((string) $primaryIncident->handover_notes)) >= 10)
            || strlen(trim((string) $session->analyst_handover_notes)) >= 10) {
            $reportScore += 3.0;
        }
        if ($primaryIncident && $primaryIncident->notes->count() >= 2) {
            $reportScore += 2.0;
        }
        $reportScore = min(10.0, round($reportScore, 2));

        $total = round(min(100.0, $triageScore + $evidenceScore + $severityScore + $classScore + $containmentScore + $recoveryScore + $reportScore), 2);
        $grade = match (true) {
            $total >= 80 => 'A',
            $total >= 70 => 'B',
            $total >= 60 => 'C',
            $total >= 50 => 'D',
            default => 'F',
        };
        $competency = $total >= 70.0 ? 'competent' : 'not_yet_competent';

        $assessment = SocAssessment::updateOrCreate(
            ['soc_session_id' => $session->id],
            [
                'trainee_id' => $session->trainee_id,
                'soc_scenario_id' => $session->soc_scenario_id,
                'alert_triage_score' => $triageScore,
                'evidence_correlation_score' => $evidenceScore,
                'severity_justification_score' => $severityScore,
                'incident_classification_score' => $classScore,
                'containment_decisions_score' => $containmentScore,
                'recovery_verification_score' => $recoveryScore,
                'report_quality_score' => $reportScore,
                'total_score' => $total,
                'percentage' => $total,
                'grade_letter' => $grade,
                'competency_status' => $competency,
                'breakdown_json' => [
                    'alert_triage' => ['score' => $triageScore, 'max' => 15],
                    'evidence_correlation' => ['score' => $evidenceScore, 'max' => 15],
                    'severity_justification' => ['score' => $severityScore, 'max' => 15],
                    'incident_classification' => ['score' => $classScore, 'max' => 15],
                    'containment_decisions' => ['score' => $containmentScore, 'max' => 15],
                    'recovery_verification' => ['score' => $recoveryScore, 'max' => 15],
                    'report_quality' => ['score' => $reportScore, 'max' => 10],
                ],
                'instructor_feedback' => $instructorFeedback,
                'assessed_by' => $assessorUserId,
                'assessed_at' => now(),
            ]
        );

        $session->update([
            'status' => 'assessed',
            'submitted_at' => $session->submitted_at ?? now(),
        ]);

        return $assessment;
    }
}
