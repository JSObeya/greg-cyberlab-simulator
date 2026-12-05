<?php

namespace App\Services\Soc;

use App\Models\Soc\SocDetectionRule;
use App\Models\Soc\SocSecurityEvent;
use Illuminate\Support\Collection;

class SocDetectionRuleEngine
{
    /**
     * Evaluate an educational detection rule against synthetic scenario/session events,
     * returning matching events, missed detections, false-positive examples, and precision/recall.
     *
     * @return array<string, mixed>
     */
    public function evaluate(SocDetectionRule $rule, int $scenarioId, ?int $sessionId = null): array
    {
        $events = SocSecurityEvent::with('asset:id,asset_uid,hostname,ip_address')
            ->where('soc_scenario_id', $scenarioId)
            ->where(function ($q) use ($sessionId): void {
                $q->whereNull('soc_session_id');
                if ($sessionId !== null) {
                    $q->orWhere('soc_session_id', $sessionId);
                }
            })
            ->orderBy('occurred_at')
            ->get();

        $matched = $events->filter(fn (SocSecurityEvent $e): bool => $this->matchesEvent($rule, $e))->values();

        // Enforce threshold within time window (sliding window check)
        $threshold = max(1, (int) $rule->threshold_count);
        $windowMinutes = max(1, (int) $rule->time_window_minutes);
        $windowTriggered = $this->meetsThresholdInWindow($matched, $threshold, $windowMinutes);

        $effectiveMatched = $windowTriggered ? $matched : collect();

        $truePositives = $effectiveMatched->where('is_malicious_ground_truth', true)->values();
        $falsePositives = $effectiveMatched->where('is_malicious_ground_truth', false)->values();

        $matchedIds = $effectiveMatched->pluck('id')->all();
        $missed = $events
            ->where('is_malicious_ground_truth', true)
            ->reject(fn (SocSecurityEvent $e): bool => in_array($e->id, $matchedIds, true))
            ->values();

        $tpCount = $truePositives->count();
        $fpCount = $falsePositives->count();
        $fnCount = $missed->count();

        $precision = ($tpCount + $fpCount) > 0 ? round(($tpCount / ($tpCount + $fpCount)) * 100, 1) : 0.0;
        $recall = ($tpCount + $fnCount) > 0 ? round(($tpCount / ($tpCount + $fnCount)) * 100, 1) : 0.0;

        $summary = [
            'evaluated_at' => now()->toIso8601String(),
            'total_events_scanned' => $events->count(),
            'threshold_triggered' => $windowTriggered,
            'matched_count' => $effectiveMatched->count(),
            'true_positive_count' => $tpCount,
            'false_positive_count' => $fpCount,
            'missed_detection_count' => $fnCount,
            'precision_percent' => $precision,
            'recall_percent' => $recall,
            'matched_events' => $effectiveMatched->map(fn (SocSecurityEvent $e) => $this->formatEventBrief($e))->all(),
            'false_positive_examples' => $falsePositives->map(fn (SocSecurityEvent $e) => $this->formatEventBrief($e))->all(),
            'missed_detections' => $missed->map(fn (SocSecurityEvent $e) => $this->formatEventBrief($e))->all(),
        ];

        $rule->update(['last_evaluation_json' => $summary]);

        return $summary;
    }

    private function matchesEvent(SocDetectionRule $rule, SocSecurityEvent $event): bool
    {
        if ($rule->event_source !== 'all' && strcasecmp($rule->event_source, (string) $event->event_source) !== 0) {
            return false;
        }

        if ($rule->event_type !== 'all' && ! str_contains(strtolower((string) $event->event_type), strtolower($rule->event_type))) {
            return false;
        }

        if ($rule->soc_asset_id !== null && (int) $event->soc_asset_id !== (int) $rule->soc_asset_id) {
            return false;
        }

        $fieldValue = match ($rule->condition_field) {
            'raw_log' => (string) ($event->raw_log ?? ''),
            'username' => (string) ($event->username ?? ''),
            'process_name' => (string) ($event->process_name ?? ''),
            'source_ip' => (string) ($event->source_ip ?? ''),
            'destination_ip' => (string) ($event->destination_ip ?? ''),
            'severity' => (string) ($event->severity ?? ''),
            'event_type' => (string) ($event->event_type ?? ''),
            default => (string) ($event->message ?? '').' '.(string) ($event->raw_log ?? ''),
        };

        $needle = trim((string) $rule->condition_value);
        if ($needle === '' || $needle === '*') {
            return true;
        }

        return match ($rule->condition_operator) {
            'equals' => strcasecmp(trim($fieldValue), $needle) === 0,
            'not_equals' => strcasecmp(trim($fieldValue), $needle) !== 0,
            'starts_with' => str_starts_with(strtolower(trim($fieldValue)), strtolower($needle)),
            default => str_contains(strtolower($fieldValue), strtolower($needle)),
        };
    }

    /**
     * @param  Collection<int, SocSecurityEvent>  $matched
     */
    private function meetsThresholdInWindow(Collection $matched, int $threshold, int $windowMinutes): bool
    {
        if ($matched->count() < $threshold) {
            return false;
        }
        if ($threshold <= 1) {
            return true;
        }

        $timestamps = $matched
            ->map(fn (SocSecurityEvent $e): int => $e->occurred_at?->getTimestamp() ?? time())
            ->sort()
            ->values()
            ->all();

        $windowSeconds = $windowMinutes * 60;
        $n = count($timestamps);
        for ($i = 0; $i < $n; $i++) {
            $count = 1;
            for ($j = $i + 1; $j < $n; $j++) {
                if (($timestamps[$j] - $timestamps[$i]) <= $windowSeconds) {
                    $count++;
                }
            }
            if ($count >= $threshold) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEventBrief(SocSecurityEvent $e): array
    {
        return [
            'id' => $e->id,
            'event_uid' => $e->event_uid,
            'occurred_at' => $e->occurred_at?->toIso8601String(),
            'event_source' => $e->event_source,
            'event_type' => $e->event_type,
            'severity' => $e->severity,
            'hostname' => $e->asset?->hostname ?? 'Unknown',
            'source_ip' => $e->source_ip,
            'message' => $e->message,
            'is_malicious_ground_truth' => $e->is_malicious_ground_truth,
        ];
    }
}
