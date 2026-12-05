<?php

namespace App\Services\Portfolio;

class PortfolioSanitizerService
{
    private const SENSITIVE_KEYS = [
        'password', 'passwd', 'secret', 'api_key', 'apikey', 'access_token',
        'refresh_token', 'private_key', 'client_secret', 'authorization',
        'cookie', 'session_token', 'ssn', 'national_id', 'credit_card', 'cvv',
    ];

    /**
     * Redact private cryptographic keys, authentication secrets, bearer/API tokens,
     * and unauthorized personal data from any text string before storage or export.
     */
    public function sanitizeText(?string $text): string
    {
        $val = (string) ($text ?? '');
        if ($val === '') {
            return '';
        }

        // 1. Redact PEM private keys
        $val = (string) preg_replace(
            '/-----BEGIN [A-Z0-9 ]*PRIVATE KEY-----[\s\S]*?-----END [A-Z0-9 ]*PRIVATE KEY-----/i',
            '[REDACTED_PRIVATE_KEY]',
            $val
        );

        // 2. Redact Bearer tokens & common API/Cloud secret prefixes (AKIA..., sk-..., ghp_...)
        $val = (string) preg_replace('/Bearer\s+[A-Za-z0-9\-._~+\/]+=*/i', 'Bearer [REDACTED_TOKEN]', $val);
        $val = (string) preg_replace('/\b(AKIA[0-9A-Z]{16}|sk-[A-Za-z0-9]{16,}|ghp_[A-Za-z0-9]{20,})\b/', '[REDACTED_SECRET_KEY]', $val);

        // 3. Redact key=value password/secret assignments
        $val = (string) preg_replace('/\b(password|passwd|secret|api_key|token)\s*[:=]\s*\S+/i', '$1=[REDACTED]', $val);

        // 4. Redact SSN / National ID patterns (e.g. 123-45-6789)
        $val = (string) preg_replace('/\b\d{3}-\d{2}-\d{4}\b/', '[REDACTED_PERSONAL_ID]', $val);

        // 5. Redact non-fictional real email addresses (allow RFC 2606 .example / .test / .invalid / .local)
        $val = (string) preg_replace_callback('/[A-Za-z0-9._%+\-]+@([A-Za-z0-9.\-]+\.[A-Za-z]{2,})/', function (array $m): string {
            $domain = strtolower($m[1]);
            foreach (['.example', '.test', '.invalid', '.local'] as $safeTld) {
                if (str_ends_with($domain, $safeTld)) {
                    return $m[0];
                }
            }

            return '[REDACTED_EMAIL]';
        }, $val);

        return strip_tags($val);
    }

    /**
     * Recursively sanitize structured evidence payloads before persistence or export.
     *
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    public function sanitizePayload(array $payload): array
    {
        $clean = [];
        foreach ($payload as $key => $value) {
            $keyLower = strtolower((string) $key);
            $isSensitiveKey = false;
            foreach (self::SENSITIVE_KEYS as $sk) {
                if (str_contains($keyLower, $sk)) {
                    $isSensitiveKey = true;
                    break;
                }
            }

            if ($isSensitiveKey) {
                $clean[$key] = '[REDACTED_SECRET]';

                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizePayload($value);
            } elseif (is_string($value)) {
                $clean[$key] = $this->sanitizeText($value);
            } else {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }
}
