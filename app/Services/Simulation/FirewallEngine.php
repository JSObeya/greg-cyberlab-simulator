<?php

namespace App\Services\Simulation;

class FirewallEngine
{
    public function __construct(public TopologyEngine $topologyEngine) {}

    /**
     * Evaluate simulated traffic against the session's active firewall rule table.
     *
     * @param  array<int, array<string, mixed>>  $rules
     * @return array{allowed: bool, action: string, matched_rule_id: ?string, reason: string}
     */
    public function evaluate(
        array $rules,
        string $sourceIp,
        string $destIp,
        string $protocol,
        string|int $port,
        string $defaultPolicy = 'allow'
    ): array {
        $enabledRules = array_values(array_filter(
            $rules,
            fn (array $rule): bool => (bool) ($rule['enabled'] ?? true)
        ));

        usort(
            $enabledRules,
            fn (array $a, array $b): int => ((int) ($a['priority'] ?? 100)) <=> ((int) ($b['priority'] ?? 100))
        );

        $protoUpper = strtoupper($protocol);
        $portStr = strtolower((string) $port);

        foreach ($enabledRules as $rule) {
            $ruleProto = strtoupper((string) ($rule['protocol'] ?? 'ANY'));
            $ruleSrc = trim((string) ($rule['source'] ?? '0.0.0.0/0'));
            $ruleDst = trim((string) ($rule['destination'] ?? '0.0.0.0/0'));
            $rulePort = strtolower(trim((string) ($rule['port'] ?? 'any')));

            $protoMatch = $ruleProto === 'ANY' || $ruleProto === $protoUpper;
            $srcMatch = $ruleSrc === '' || strtolower($ruleSrc) === 'any' || $this->topologyEngine->ipInCidr($sourceIp, $ruleSrc);
            $dstMatch = $ruleDst === '' || strtolower($ruleDst) === 'any' || $this->topologyEngine->ipInCidr($destIp, $ruleDst);
            $portMatch = $rulePort === '' || $rulePort === 'any' || $rulePort === $portStr;

            if ($protoMatch && $srcMatch && $dstMatch && $portMatch) {
                $action = strtoupper((string) ($rule['action'] ?? 'ALLOW'));

                return [
                    'allowed' => $action === 'ALLOW',
                    'action' => $action,
                    'matched_rule_id' => (string) ($rule['id'] ?? ''),
                    'reason' => "Matched rule #{$rule['priority']} ({$action} {$ruleProto} port {$rulePort}): ".($rule['note'] ?? ''),
                ];
            }
        }

        $allowByDefault = strtolower($defaultPolicy) !== 'deny';

        return [
            'allowed' => $allowByDefault,
            'action' => $allowByDefault ? 'ALLOW' : 'DENY',
            'matched_rule_id' => null,
            'reason' => 'Default firewall policy: '.strtoupper($defaultPolicy),
        ];
    }
}
