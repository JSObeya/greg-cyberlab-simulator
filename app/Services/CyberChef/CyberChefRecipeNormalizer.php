<?php

namespace App\Services\CyberChef;

use App\Models\CyberChef\CyberChefOperationPolicy;

class CyberChefRecipeNormalizer
{
    /**
     * Network-enabled GCHQ CyberChef operations permanently forbidden in offline training.
     *
     * @var array<int, string>
     */
    public const FORBIDDEN_NETWORK_OPS = [
        'http request',
        'http_request',
        'dns over https',
        'dns_over_https',
        'show on map',
        'show_on_map',
        'resolve dns',
        'resolve_dns',
        'socket',
        'fetch',
        'curl',
    ];

    /**
     * Canonical mapping from official upstream GCHQ CyberChef display operation names
     * to Greg & Co. server-side deterministic verification slugs.
     *
     * @var array<string, string>
     */
    private const GCHQ_NAME_TO_SLUG = [
        'to base64' => 'to_base64',
        'from base64' => 'from_base64',
        'to hex' => 'to_hex',
        'from hex' => 'from_hex',
        'to binary' => 'to_binary',
        'from binary' => 'from_binary',
        'to decimal' => 'to_decimal',
        'from decimal' => 'from_decimal',
        'to base' => 'convert_base',
        'from base' => 'convert_base',
        'url encode' => 'url_encode',
        'url decode' => 'url_decode',
        'defang url' => 'defang_url',
        'defang ip addresses' => 'defang_url',
        'md5' => 'md5',
        'sha2' => 'sha256',
        'sha-256' => 'sha256',
        'sha256' => 'sha256',
        'sha-512' => 'sha512',
        'sha512' => 'sha512',
        'hmac' => 'hmac_sha256',
        'aes encrypt' => 'aes_encrypt',
        'aes decrypt' => 'aes_decrypt',
        'xor' => 'xor',
        'rot13' => 'rot13',
        'regular expression' => 'regex_extract',
        'extract ip addresses' => 'regex_extract',
        'extract urls' => 'regex_extract',
        'extract email addresses' => 'regex_extract',
        'from unix timestamp' => 'from_unix_timestamp',
        'to unix timestamp' => 'to_unix_timestamp',
        'to hexdump' => 'to_hexdump',
        'detect file type' => 'detect_file_type',
        'strings' => 'strings',
        'from quoted printable' => 'from_quoted_printable',
        'parse email headers' => 'parse_email_headers',
        'gzip' => 'gzip',
        'gunzip' => 'gunzip',
        'reverse' => 'reverse',
        'find / replace' => 'find_replace',
    ];

    /**
     * Normalize either official GCHQ CyberChef recipe JSON (`[{op: "From Base64", args: [...], disabled: false}]`)
     * or internal canonical recipe JSON (`[{op: "from_base64", params: {...}, enabled: true}]`)
     * into a unified canonical structure for server-side deterministic verification.
     *
     * @param  array<int, mixed>  $rawRecipe
     * @return array{steps: array<int, array<string, mixed>>, blocked_ops: array<int, string>, policy_violations: array<int, string>}
     */
    public function normalize(array $rawRecipe, ?CyberChefOperationPolicy $policy = null, ?array $exercisePermittedOps = null): array
    {
        $steps = [];
        $blockedFound = [];
        $policyViolations = [];

        $blockedSet = array_map('strtolower', array_merge(
            self::FORBIDDEN_NETWORK_OPS,
            $policy?->blocked_operations_json ?? []
        ));

        $permittedRaw = $exercisePermittedOps ?: ($policy?->permitted_operations_json ?: null);
        $permittedNormalized = $permittedRaw !== null
            ? array_values(array_unique(array_merge(
                array_map('strtolower', $permittedRaw),
                array_map(fn (string $n): string => $this->mapOpNameToSlug($n), $permittedRaw)
            )))
            : null;

        foreach ($rawRecipe as $idx => $item) {
            if (! is_array($item) || empty($item['op'])) {
                continue;
            }

            $disabled = array_key_exists('disabled', $item)
                ? (bool) $item['disabled']
                : ! (bool) ($item['enabled'] ?? true);

            if ($disabled) {
                continue;
            }

            $originalOp = trim((string) $item['op']);
            $lowerOp = strtolower($originalOp);
            $slug = $this->mapOpNameToSlug($originalOp);

            if (in_array($lowerOp, $blockedSet, true) || in_array($slug, $blockedSet, true)) {
                $blockedFound[] = $originalOp;

                continue;
            }

            if ($permittedNormalized !== null && ! in_array($lowerOp, $permittedNormalized, true) && ! in_array($slug, $permittedNormalized, true)) {
                $policyViolations[] = $originalOp;
            }

            $params = is_array($item['params'] ?? null) ? $item['params'] : [];
            if ($params === [] && is_array($item['args'] ?? null)) {
                $params = $this->mapGchqArgsToParams($originalOp, $slug, $item['args']);
                // Handle SHA2 512 arg specifically
                if ($lowerOp === 'sha2' && isset($item['args'][0]) && (string) $item['args'][0] === '512') {
                    $slug = 'sha512';
                }
            }

            $steps[] = [
                'index' => $idx,
                'op' => $slug,
                'gchq_op' => $originalOp,
                'enabled' => true,
                'params' => $params,
            ];
        }

        return [
            'steps' => $steps,
            'blocked_ops' => array_values(array_unique($blockedFound)),
            'policy_violations' => array_values(array_unique($policyViolations)),
        ];
    }

    public function mapOpNameToSlug(string $opName): string
    {
        $lower = strtolower(trim($opName));
        if (isset(self::GCHQ_NAME_TO_SLUG[$lower])) {
            return self::GCHQ_NAME_TO_SLUG[$lower];
        }

        return strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', trim($opName)));
    }

    /**
     * Check input text for indicators of real confidential/sensitive secrets
     * WITHOUT returning or logging the raw matched string.
     *
     * @return array<int, string> Warning categories detected
     */
    public function detectSensitiveInputCategories(string $input): array
    {
        if (trim($input) === '') {
            return [];
        }

        $warnings = [];
        if (preg_match('/-----BEGIN\s+(RSA|EC|OPENSSH|DSA|PGP)?\s*PRIVATE KEY-----/i', $input)) {
            $warnings[] = 'private_cryptographic_key';
        }
        if (preg_match('/\b(AKIA[0-9A-Z]{16}|ghp_[A-Za-z0-9]{20,}|sk-[A-Za-z0-9]{20,})\b/', $input)) {
            $warnings[] = 'live_api_secret_token';
        }
        if (preg_match('/\b\d{3}-\d{2}-\d{4}\b/', $input)) {
            $warnings[] = 'national_id_or_ssn_pattern';
        }

        return $warnings;
    }

    /**
     * @param  array<int, mixed>  $args
     * @return array<string, mixed>
     */
    private function mapGchqArgsToParams(string $originalOp, string $slug, array $args): array
    {
        $lower = strtolower($originalOp);

        return match (true) {
            $slug === 'from_hex' || $slug === 'to_hex' => [
                'delimiter' => is_string($args[0] ?? null) ? $args[0] : 'Space',
            ],
            $slug === 'xor' => [
                'key' => is_array($args[0] ?? null) ? (string) ($args[0]['string'] ?? '') : (string) ($args[0] ?? ''),
                'key_format' => is_array($args[0] ?? null) ? strtolower((string) ($args[0]['option'] ?? 'hex')) : 'hex',
            ],
            $lower === 'extract ip addresses' => [
                'pattern' => '(?:(?:25[0-5]|2[0-4]\d|[01]?\d\d?)\.){3}(?:25[0-5]|2[0-4]\d|[01]?\d\d?)',
            ],
            $lower === 'extract urls' => [
                'pattern' => 'https?://[^\s"\'<>]+',
            ],
            $lower === 'extract email addresses' => [
                'pattern' => '[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}',
            ],
            $slug === 'regex_extract' => [
                'pattern' => is_string($args[1] ?? null) && $args[1] !== '' ? $args[1] : (is_string($args[0] ?? null) ? $args[0] : ''),
            ],
            default => [],
        };
    }
}
