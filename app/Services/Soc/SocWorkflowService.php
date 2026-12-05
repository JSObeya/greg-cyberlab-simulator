<?php

namespace App\Services\Soc;

use App\Models\Soc\SocAlert;
use App\Models\Soc\SocAsset;
use App\Models\Soc\SocEvidenceItem;
use App\Models\Soc\SocIncident;
use App\Models\Soc\SocIncidentNote;
use App\Models\Soc\SocScenario;
use App\Models\Soc\SocSecurityEvent;
use App\Models\Soc\SocSession;
use App\Models\Trainee;
use App\Services\AuditService;
use Illuminate\Support\Str;
use RuntimeException;

class SocWorkflowService
{
    /**
     * Launch or resume an isolated per-trainee Virtual SOC scenario session,
     * cloning template alerts into isolated session alerts so trainees never collide.
     */
    public function startOrResumeSession(SocScenario $scenario, Trainee $trainee): SocSession
    {
        $existing = SocSession::where('soc_scenario_id', $scenario->id)
            ->where('trainee_id', $trainee->id)
            ->where('status', 'active')
            ->latest('id')
            ->first();

        if ($existing) {
            return $existing;
        }

        $cohortId = $trainee->enrolments()->latest('id')->value('cohort_id');

        $session = SocSession::create([
            'session_uid' => 'SOCS-'.strtoupper(Str::random(10)),
            'soc_organization_id' => $scenario->soc_organization_id,
            'soc_scenario_id' => $scenario->id,
            'trainee_id' => $trainee->id,
            'cohort_id' => $cohortId,
            'status' => 'active',
            'started_at' => now(),
            'asset_states_json' => [],
        ]);

        // Clone scenario template alerts (where soc_session_id is null) into isolated trainee alerts
        $templateAlerts = SocAlert::where('soc_scenario_id', $scenario->id)
            ->whereNull('soc_session_id')
            ->orderByDesc('priority_score')
            ->get();

        foreach ($templateAlerts as $tpl) {
            SocAlert::create([
                'alert_uid' => $tpl->alert_uid.'-'.strtoupper(Str::random(4)),
                'soc_scenario_id' => $scenario->id,
                'soc_session_id' => $session->id,
                'soc_asset_id' => $tpl->soc_asset_id,
                'title' => $tpl->title,
                'description' => $tpl->description,
                'severity' => $tpl->severity,
                'priority_score' => $tpl->priority_score,
                'triage_status' => 'new',
                'mitre_technique_id' => $tpl->mitre_technique_id,
                'related_event_ids_json' => $tpl->related_event_ids_json,
                'is_true_positive_ground_truth' => $tpl->is_true_positive_ground_truth,
            ]);
        }

        AuditService::record('soc.session.started', 'SocSession', $session->id, [
            'scenario_code' => $scenario->scenario_code,
            'trainee_id' => $trainee->id,
        ], $trainee->user_id);

        return $session;
    }

    /**
     * Advance an incident through the 7-stage SOC workflow:
     * New -> Assigned -> Investigating -> Contained -> Remediated -> Recovered -> Closed.
     * Requires written justification and supporting evidence for containment/remediation/recovery/closure.
     *
     * @param  array<int, int>  $supportingEvidenceIds
     * @param  array<string, mixed>  $fields
     */
    public function transitionIncidentStatus(
        SocIncident $incident,
        string $targetStatus,
        string $justification,
        array $supportingEvidenceIds,
        int $actorUserId,
        array $fields = []
    ): SocIncident {
        $stages = SocIncident::WORKFLOW_STAGES;
        if (! in_array($targetStatus, $stages, true)) {
            throw new RuntimeException("Invalid incident status '{$targetStatus}'.");
        }

        $currentIndex = array_search($incident->status, $stages, true);
        $targetIndex = array_search($targetStatus, $stages, true);

        if ($targetIndex < $currentIndex) {
            throw new RuntimeException('Incident status cannot move backward in the audited response lifecycle.');
        }

        if (strlen(trim($justification)) < 10) {
            throw new RuntimeException('Every incident decision requires at least 10 characters of written justification.');
        }

        $evidenceRequiredStages = ['contained', 'remediated', 'recovered', 'closed'];
        $hasSupportingEvidence = count($supportingEvidenceIds) > 0
            || count($incident->linked_event_ids_json ?? []) > 0
            || $incident->evidenceItems()->exists();

        if (in_array($targetStatus, $evidenceRequiredStages, true) && ! $hasSupportingEvidence) {
            throw new RuntimeException("Stage '{$targetStatus}' requires supporting digital evidence or correlated security events.");
        }

        $timeline = $incident->timeline_json ?? [];
        $timeline[] = [
            'timestamp' => now()->toIso8601String(),
            'event' => 'Status Transition: '.strtoupper($incident->status).' -> '.strtoupper($targetStatus),
            'detail' => trim($justification),
            'evidence_count' => count($supportingEvidenceIds),
        ];

        $updates = [
            'status' => $targetStatus,
            'timeline_json' => $timeline,
        ];

        if ($targetStatus === 'assigned' && empty($incident->assigned_to_user_id)) {
            $updates['assigned_to_user_id'] = $actorUserId;
        }
        if ($targetStatus === 'contained') {
            $updates['containment_justification'] = $fields['containment_justification'] ?? $justification;
        }
        if ($targetStatus === 'remediated') {
            $updates['remediation_summary'] = $fields['remediation_summary'] ?? $justification;
        }
        if ($targetStatus === 'recovered') {
            $updates['recovery_verification'] = $fields['recovery_verification'] ?? $justification;
        }
        if ($targetStatus === 'closed') {
            $updates['closure_report'] = $fields['closure_report'] ?? $justification;
        }
        if (! empty($fields['severity'])) {
            $updates['severity'] = $fields['severity'];
        }
        if (! empty($fields['severity_justification'])) {
            $updates['severity_justification'] = $fields['severity_justification'];
        }
        if (! empty($fields['classification'])) {
            $updates['classification'] = $fields['classification'];
        }
        if (! empty($fields['handover_notes'])) {
            $updates['handover_notes'] = $fields['handover_notes'];
        }

        $incident->update($updates);

        SocIncidentNote::create([
            'soc_incident_id' => $incident->id,
            'author_user_id' => $actorUserId,
            'note_type' => 'status_transition',
            'content' => "[{$targetStatus}] ".trim($justification),
            'supporting_evidence_ids_json' => array_values(array_map('intval', $supportingEvidenceIds)),
        ]);

        // Emit synthetic containment / recovery verification telemetry for the trainee's isolated session
        if (in_array($targetStatus, ['contained', 'recovered'], true)) {
            SocSecurityEvent::create([
                'event_uid' => 'EVT-SYN-'.strtoupper(Str::random(8)),
                'soc_scenario_id' => $incident->soc_scenario_id,
                'soc_session_id' => $incident->soc_session_id,
                'occurred_at' => now(),
                'event_source' => 'siem',
                'event_type' => $targetStatus === 'contained' ? 'containment_verified' : 'recovery_health_check_passed',
                'severity' => 'informational',
                'message' => $targetStatus === 'contained'
                    ? "Simulated containment enforced for {$incident->incident_uid}: malicious telemetry halted."
                    : "Simulated recovery validation completed for {$incident->incident_uid}: normal baseline services verified.",
                'raw_log' => json_encode(['incident_uid' => $incident->incident_uid, 'stage' => $targetStatus, 'simulated' => true]),
                'is_malicious_ground_truth' => false,
                'is_false_positive_trap' => false,
            ]);
        }

        AuditService::record('soc.incident.transitioned', 'SocIncident', $incident->id, [
            'incident_uid' => $incident->incident_uid,
            'status' => $targetStatus,
        ], $actorUserId);

        return $incident->fresh(['notes.author:id,name', 'evidenceItems']);
    }

    /**
     * Drag-and-drop correlation of synthetic events, alerts, local TI indicators, or MITRE techniques onto a ticket.
     */
    public function correlateArtifact(
        SocIncident $incident,
        ?int $eventId = null,
        ?int $alertId = null,
        ?int $indicatorId = null,
        ?string $mitreTechniqueId = null
    ): SocIncident {
        $events = array_values(array_unique(array_map('intval', $incident->linked_event_ids_json ?? [])));
        $alerts = array_values(array_unique(array_map('intval', $incident->linked_alert_ids_json ?? [])));
        $indicators = array_values(array_unique(array_map('intval', $incident->linked_indicator_ids_json ?? [])));
        $mitre = array_values(array_unique(array_map('strval', $incident->mapped_mitre_ids_json ?? [])));
        $timeline = $incident->timeline_json ?? [];

        if ($eventId && ! in_array($eventId, $events, true)) {
            $events[] = $eventId;
            $ev = SocSecurityEvent::find($eventId);
            $timeline[] = [
                'timestamp' => now()->toIso8601String(),
                'event' => 'Correlated Security Event',
                'detail' => $ev ? "{$ev->event_uid}: {$ev->message}" : "Event #{$eventId}",
            ];
            if ($ev && $ev->mitre_technique_id && ! in_array($ev->mitre_technique_id, $mitre, true)) {
                $mitre[] = $ev->mitre_technique_id;
            }
        }

        if ($alertId && ! in_array($alertId, $alerts, true)) {
            $alerts[] = $alertId;
            $timeline[] = [
                'timestamp' => now()->toIso8601String(),
                'event' => 'Correlated SIEM Alert',
                'detail' => "Alert #{$alertId} linked to incident.",
            ];
        }

        if ($indicatorId && ! in_array($indicatorId, $indicators, true)) {
            $indicators[] = $indicatorId;
            $timeline[] = [
                'timestamp' => now()->toIso8601String(),
                'event' => 'Correlated Threat Intelligence IOC',
                'detail' => "Local TI Indicator #{$indicatorId} attached.",
            ];
        }

        if ($mitreTechniqueId && ! in_array($mitreTechniqueId, $mitre, true)) {
            $mitre[] = $mitreTechniqueId;
            $timeline[] = [
                'timestamp' => now()->toIso8601String(),
                'event' => 'Mapped MITRE ATT&CK Technique',
                'detail' => "Technique {$mitreTechniqueId} mapped.",
            ];
        }

        $incident->update([
            'linked_event_ids_json' => $events,
            'linked_alert_ids_json' => $alerts,
            'linked_indicator_ids_json' => $indicators,
            'mapped_mitre_ids_json' => $mitre,
            'timeline_json' => $timeline,
        ]);

        return $incident->fresh();
    }

    /**
     * Apply a purely simulated containment/remediation action inside the trainee's isolated session.
     *
     * @return array<string, mixed>
     */
    public function applySimulatedAssetAction(
        SocSession $session,
        SocAsset $asset,
        string $action,
        string $reason,
        int $actorUserId
    ): array {
        $allowed = [
            'isolate_host',
            'block_source_ip',
            'reset_credentials',
            'revoke_public_acl',
            'quarantine_attachment',
            'disable_rogue_port',
            'restore_clean_backup',
            'release_isolation',
        ];
        if (! in_array($action, $allowed, true)) {
            throw new RuntimeException("Unsupported simulated SOC action '{$action}'.");
        }

        $states = $session->asset_states_json ?? [];
        $current = $states[$asset->asset_uid] ?? [
            'is_isolated' => false,
            'actions' => [],
            'health_status' => $asset->health_status,
        ];

        $current['is_isolated'] = $action === 'isolate_host' ? true : ($action === 'release_isolation' ? false : $current['is_isolated']);
        $current['health_status'] = in_array($action, ['restore_clean_backup', 'revoke_public_acl', 'reset_credentials', 'disable_rogue_port', 'quarantine_attachment'], true)
            ? 'remediated'
            : ($action === 'isolate_host' ? 'isolated' : $current['health_status']);

        $current['actions'][] = [
            'action' => $action,
            'reason' => $reason,
            'performed_at' => now()->toIso8601String(),
        ];
        $states[$asset->asset_uid] = $current;

        $session->update(['asset_states_json' => $states]);

        // Auto-capture a verifiable evidence card for the containment action
        $payload = [
            'asset_uid' => $asset->asset_uid,
            'hostname' => $asset->hostname,
            'ip_address' => $asset->ip_address,
            'simulated_action' => $action,
            'reason' => $reason,
            'simulated_only' => true,
        ];

        SocEvidenceItem::create([
            'evidence_uid' => 'EVD-SOC-'.strtoupper(Str::random(8)),
            'soc_session_id' => $session->id,
            'trainee_id' => $session->trainee_id,
            'source_type' => 'asset_inspection',
            'title' => "Simulated Action ({$action}) on {$asset->hostname}",
            'summary' => $reason,
            'artifact_payload_json' => $payload,
            'sha256_hash' => hash('sha256', (string) json_encode($payload)),
            'chain_of_custody_json' => [
                ['action' => 'captured_simulated_response', 'actor_user_id' => $actorUserId, 'at' => now()->toIso8601String()],
            ],
            'captured_at' => now(),
        ]);

        AuditService::record('soc.asset.simulated_action', 'SocSession', $session->id, [
            'asset_uid' => $asset->asset_uid,
            'action' => $action,
        ], $actorUserId);

        return $current;
    }
}
