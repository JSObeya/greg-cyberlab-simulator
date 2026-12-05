<?php

namespace App\Services\CyberChef;

use DateTimeImmutable;
use DateTimeZone;

class CyberChefEngine
{
    /**
     * Full interactive CyberChef operation catalog with parameter schemas
     * for drag-and-drop recipe construction in the browser and deterministic PHP execution.
     *
     * @return array<int, array<string, mixed>>
     */
    public function operationCatalog(): array
    {
        return [
            // Data Format & Encoding
            [
                'op' => 'to_base64',
                'name' => 'To Base64',
                'category' => 'Data Format',
                'description' => 'Encode raw bytes or UTF-8 text into RFC 4648 Base64 notation.',
                'params' => [
                    ['key' => 'alphabet', 'label' => 'Alphabet', 'type' => 'select', 'default' => 'standard', 'options' => [
                        ['value' => 'standard', 'label' => 'Standard (A-Za-z0-9+/=)'],
                        ['value' => 'url_safe', 'label' => 'URL-Safe (A-Za-z0-9-_)'],
                    ]],
                ],
            ],
            [
                'op' => 'from_base64',
                'name' => 'From Base64',
                'category' => 'Data Format',
                'description' => 'Decode Base64-encoded text back into UTF-8 or raw bytes.',
                'params' => [
                    ['key' => 'alphabet', 'label' => 'Alphabet', 'type' => 'select', 'default' => 'standard', 'options' => [
                        ['value' => 'standard', 'label' => 'Standard (A-Za-z0-9+/=)'],
                        ['value' => 'url_safe', 'label' => 'URL-Safe (A-Za-z0-9-_)'],
                    ]],
                    ['key' => 'strict', 'label' => 'Strict Character Check', 'type' => 'checkbox', 'default' => false],
                ],
            ],
            [
                'op' => 'to_hex',
                'name' => 'To Hex',
                'category' => 'Data Format',
                'description' => 'Convert text or raw bytes into hexadecimal byte pairs.',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'space', 'options' => [
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'none', 'label' => 'None'],
                        ['value' => 'colon', 'label' => 'Colon (:)'],
                        ['value' => '0x', 'label' => '0x Prefix'],
                    ]],
                    ['key' => 'uppercase', 'label' => 'Uppercase Hex', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'from_hex',
                'name' => 'From Hex',
                'category' => 'Data Format',
                'description' => 'Convert hexadecimal byte notation back into ASCII/UTF-8 or raw bytes.',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'auto', 'options' => [
                        ['value' => 'auto', 'label' => 'Auto'],
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'none', 'label' => 'None'],
                        ['value' => 'colon', 'label' => 'Colon (:)'],
                    ]],
                ],
            ],
            [
                'op' => 'to_binary',
                'name' => 'To Binary',
                'category' => 'Data Format',
                'description' => 'Convert ASCII/UTF-8 text bytes into 8-bit binary strings.',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'space', 'options' => [
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'none', 'label' => 'None'],
                    ]],
                ],
            ],
            [
                'op' => 'from_binary',
                'name' => 'From Binary',
                'category' => 'Data Format',
                'description' => 'Convert 8-bit binary sequences back into ASCII/UTF-8 text.',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'auto', 'options' => [
                        ['value' => 'auto', 'label' => 'Auto'],
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'none', 'label' => 'None'],
                    ]],
                ],
            ],
            [
                'op' => 'to_decimal',
                'name' => 'To Decimal',
                'category' => 'Data Format',
                'description' => 'Convert each byte of text into its unsigned decimal byte value (0–255).',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'space', 'options' => [
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'comma', 'label' => 'Comma'],
                    ]],
                ],
            ],
            [
                'op' => 'from_decimal',
                'name' => 'From Decimal',
                'category' => 'Data Format',
                'description' => 'Convert space- or comma-separated decimal byte values (0–255) into text.',
                'params' => [
                    ['key' => 'delimiter', 'label' => 'Delimiter', 'type' => 'select', 'default' => 'auto', 'options' => [
                        ['value' => 'auto', 'label' => 'Auto'],
                        ['value' => 'space', 'label' => 'Space'],
                        ['value' => 'comma', 'label' => 'Comma'],
                    ]],
                ],
            ],
            [
                'op' => 'convert_base',
                'name' => 'Convert Base (Radix)',
                'category' => 'Data Format',
                'description' => 'Perform numeric base conversion (e.g., Base 10 -> Base 2, Base 2 -> Base 10, Base 16 -> Base 10) on numeric tokens.',
                'params' => [
                    ['key' => 'from_base', 'label' => 'From Base (2-36)', 'type' => 'number', 'default' => 10],
                    ['key' => 'to_base', 'label' => 'To Base (2-36)', 'type' => 'number', 'default' => 2],
                ],
            ],
            [
                'op' => 'url_encode',
                'name' => 'URL Encode',
                'category' => 'Encoding',
                'description' => 'Percent-encode reserved or special characters for safe URI transport.',
                'params' => [
                    ['key' => 'encode_all', 'label' => 'Encode All Special Chars', 'type' => 'checkbox', 'default' => false],
                ],
            ],
            [
                'op' => 'url_decode',
                'name' => 'URL Decode',
                'category' => 'Encoding',
                'description' => 'Safely decode percent-encoded URL strings offline without visiting any URL.',
                'params' => [
                    ['key' => 'plus_as_space', 'label' => 'Treat + as Space', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'from_quoted_printable',
                'name' => 'From Quoted Printable',
                'category' => 'Encoding',
                'description' => 'Decode MIME Quoted-Printable (=XX) email body or header fragments.',
                'params' => [],
            ],
            [
                'op' => 'rot13',
                'name' => 'ROT13',
                'category' => 'Encoding',
                'description' => 'Apply reversible Caesar letter rotation (default shift 13).',
                'params' => [
                    ['key' => 'amount', 'label' => 'Shift Amount', 'type' => 'number', 'default' => 13],
                ],
            ],

            // Hashing
            [
                'op' => 'md5',
                'name' => 'MD5',
                'category' => 'Hashing',
                'description' => 'Compute a 128-bit (32 hex chars) MD5 digest for legacy compatibility analysis.',
                'params' => [],
            ],
            [
                'op' => 'sha256',
                'name' => 'SHA2 (SHA-256)',
                'category' => 'Hashing',
                'description' => 'Compute a cryptographic 256-bit (64 hex chars) SHA-256 digest.',
                'params' => [],
            ],
            [
                'op' => 'sha512',
                'name' => 'SHA2 (SHA-512)',
                'category' => 'Hashing',
                'description' => 'Compute a cryptographic 512-bit (128 hex chars) SHA-512 digest.',
                'params' => [],
            ],
            [
                'op' => 'hash_compare',
                'name' => 'Compare Checksum',
                'category' => 'Hashing',
                'description' => 'Compare the computed digest against a trusted reference checksum.',
                'params' => [
                    ['key' => 'expected_hash', 'label' => 'Trusted Reference Hash', 'type' => 'text', 'default' => ''],
                ],
            ],

            // Encryption & Ciphers
            [
                'op' => 'aes_encrypt',
                'name' => 'AES Encrypt',
                'category' => 'Encryption & Ciphers',
                'description' => 'Encrypt plaintext with AES-256-GCM (authenticated) or AES-256-CBC (educational comparison) using training-only key & IV/nonce.',
                'params' => [
                    ['key' => 'mode', 'label' => 'Cipher Mode', 'type' => 'select', 'default' => 'AES-256-GCM', 'options' => [
                        ['value' => 'AES-256-GCM', 'label' => 'AES-256-GCM (Authenticated — Recommended)'],
                        ['value' => 'AES-256-CBC', 'label' => 'AES-256-CBC (Unauthenticated — Educational Only)'],
                    ]],
                    ['key' => 'key', 'label' => 'Key (UTF-8 or Hex)', 'type' => 'text', 'default' => ''],
                    ['key' => 'key_encoding', 'label' => 'Key Format', 'type' => 'select', 'default' => 'utf8', 'options' => [
                        ['value' => 'utf8', 'label' => 'UTF-8 (32 bytes)'],
                        ['value' => 'hex', 'label' => 'Hex (64 hex chars)'],
                    ]],
                    ['key' => 'iv', 'label' => 'IV / Nonce (Hex)', 'type' => 'text', 'default' => ''],
                    ['key' => 'output_encoding', 'label' => 'Output Format', 'type' => 'select', 'default' => 'hex', 'options' => [
                        ['value' => 'hex', 'label' => 'Hex'],
                        ['value' => 'base64', 'label' => 'Base64'],
                    ]],
                ],
            ],
            [
                'op' => 'aes_decrypt',
                'name' => 'AES Decrypt',
                'category' => 'Encryption & Ciphers',
                'description' => 'Decrypt AES-256-GCM (verifying GCM auth tag) or AES-256-CBC ciphertext back to plaintext.',
                'params' => [
                    ['key' => 'mode', 'label' => 'Cipher Mode', 'type' => 'select', 'default' => 'AES-256-GCM', 'options' => [
                        ['value' => 'AES-256-GCM', 'label' => 'AES-256-GCM (Authenticated — Recommended)'],
                        ['value' => 'AES-256-CBC', 'label' => 'AES-256-CBC (Unauthenticated — Educational Only)'],
                    ]],
                    ['key' => 'key', 'label' => 'Key (UTF-8 or Hex)', 'type' => 'text', 'default' => ''],
                    ['key' => 'key_encoding', 'label' => 'Key Format', 'type' => 'select', 'default' => 'utf8', 'options' => [
                        ['value' => 'utf8', 'label' => 'UTF-8 (32 bytes)'],
                        ['value' => 'hex', 'label' => 'Hex (64 hex chars)'],
                    ]],
                    ['key' => 'iv', 'label' => 'IV / Nonce (Hex)', 'type' => 'text', 'default' => ''],
                    ['key' => 'tag', 'label' => 'GCM Auth Tag (Hex, optional if appended)', 'type' => 'text', 'default' => ''],
                    ['key' => 'input_encoding', 'label' => 'Input Format', 'type' => 'select', 'default' => 'hex', 'options' => [
                        ['value' => 'hex', 'label' => 'Hex'],
                        ['value' => 'base64', 'label' => 'Base64'],
                    ]],
                ],
            ],
            [
                'op' => 'xor',
                'name' => 'XOR',
                'category' => 'Encryption & Ciphers',
                'description' => 'Apply reversible repeating-key bitwise XOR (educational demonstration only — NOT secure encryption).',
                'params' => [
                    ['key' => 'key', 'label' => 'XOR Key', 'type' => 'text', 'default' => ''],
                    ['key' => 'key_encoding', 'label' => 'Key Format', 'type' => 'select', 'default' => 'utf8', 'options' => [
                        ['value' => 'utf8', 'label' => 'UTF-8'],
                        ['value' => 'hex', 'label' => 'Hex'],
                    ]],
                ],
            ],

            // Extractors & Regex
            [
                'op' => 'regular_expression',
                'name' => 'Regular Expression',
                'category' => 'Extractors & Regex',
                'description' => 'Extract structured matches from synthetic security logs using a custom regex or built-in preset.',
                'params' => [
                    ['key' => 'preset', 'label' => 'Built-In Preset', 'type' => 'select', 'default' => 'custom', 'options' => [
                        ['value' => 'custom', 'label' => 'Custom Regex Pattern'],
                        ['value' => 'ipv4', 'label' => 'IPv4 Addresses'],
                        ['value' => 'email', 'label' => 'Email Addresses'],
                        ['value' => 'sha256', 'label' => 'SHA-256 Hashes (64 hex)'],
                        ['value' => 'md5', 'label' => 'MD5 Hashes (32 hex)'],
                        ['value' => 'event_id', 'label' => 'Event IDs (EVT-YYYY-NNNN)'],
                        ['value' => 'domain', 'label' => 'Reserved Lab Domains (.example/.test)'],
                    ]],
                    ['key' => 'pattern', 'label' => 'Custom Pattern (PCRE body)', 'type' => 'text', 'default' => ''],
                    ['key' => 'case_insensitive', 'label' => 'Case Insensitive (i)', 'type' => 'checkbox', 'default' => true],
                    ['key' => 'unique', 'label' => 'Deduplicate Matches', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'extract_ips',
                'name' => 'Extract IP Addresses',
                'category' => 'Extractors & Regex',
                'description' => 'Extract unique IPv4 addresses from logs or headers.',
                'params' => [
                    ['key' => 'unique', 'label' => 'Unique Only', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'extract_emails',
                'name' => 'Extract Email Addresses',
                'category' => 'Extractors & Regex',
                'description' => 'Extract unique email addresses from logs or email headers.',
                'params' => [
                    ['key' => 'unique', 'label' => 'Unique Only', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'extract_domains',
                'name' => 'Extract Domains',
                'category' => 'Extractors & Regex',
                'description' => 'Extract domain names from URLs, logs, or synthetic email headers.',
                'params' => [
                    ['key' => 'unique', 'label' => 'Unique Only', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'defang_urls',
                'name' => 'Defang URL / Indicators',
                'category' => 'Extractors & Regex',
                'description' => 'Safely defang URLs and IPs (hxxp:// and [.]) for incident reporting.',
                'params' => [],
            ],
            [
                'op' => 'unique_lines',
                'name' => 'Unique',
                'category' => 'Extractors & Regex',
                'description' => 'Remove duplicate lines from extracted output.',
                'params' => [],
            ],
            [
                'op' => 'sort_lines',
                'name' => 'Sort',
                'category' => 'Extractors & Regex',
                'description' => 'Sort output lines alphabetically or chronologically.',
                'params' => [
                    ['key' => 'reverse', 'label' => 'Reverse Order', 'type' => 'checkbox', 'default' => false],
                ],
            ],
            [
                'op' => 'find_replace',
                'name' => 'Find / Replace',
                'category' => 'Extractors & Regex',
                'description' => 'Replace a literal string or pattern across the current buffer.',
                'params' => [
                    ['key' => 'find', 'label' => 'Find', 'type' => 'text', 'default' => ''],
                    ['key' => 'replace', 'label' => 'Replace With', 'type' => 'text', 'default' => ''],
                ],
            ],

            // Date & Time
            [
                'op' => 'from_unix_timestamp',
                'name' => 'From UNIX Timestamp',
                'category' => 'Date & Time',
                'description' => 'Convert Unix epoch timestamps (seconds or milliseconds) into UTC ISO-8601 dates.',
                'params' => [
                    ['key' => 'units', 'label' => 'Units', 'type' => 'select', 'default' => 'seconds', 'options' => [
                        ['value' => 'seconds', 'label' => 'Seconds (s)'],
                        ['value' => 'milliseconds', 'label' => 'Milliseconds (ms)'],
                    ]],
                ],
            ],
            [
                'op' => 'normalize_timestamps',
                'name' => 'Normalize Timestamps to UTC',
                'category' => 'Date & Time',
                'description' => 'Convert mixed Unix epoch and multi-timezone log timestamps into unified UTC ISO-8601 format.',
                'params' => [
                    ['key' => 'sort_chronological', 'label' => 'Sort Timeline Chronologically', 'type' => 'checkbox', 'default' => true],
                ],
            ],

            // Forensics & File Inspection
            [
                'op' => 'to_hexdump',
                'name' => 'To Hexdump',
                'category' => 'Forensics & File Inspection',
                'description' => 'Render canonical 16-byte-per-line hexadecimal + ASCII dump for file signature inspection.',
                'params' => [
                    ['key' => 'max_bytes', 'label' => 'Max Bytes to Display', 'type' => 'number', 'default' => 256],
                ],
            ],
            [
                'op' => 'detect_file_type',
                'name' => 'Detect File Type (Magic Bytes)',
                'category' => 'Forensics & File Inspection',
                'description' => 'Inspect leading magic bytes to identify true file format and flag mismatched extensions.',
                'params' => [
                    ['key' => 'declared_filename', 'label' => 'Declared Filename (optional mismatch check)', 'type' => 'text', 'default' => ''],
                ],
            ],
            [
                'op' => 'parse_email_headers',
                'name' => 'Parse Email Headers & MIME',
                'category' => 'Forensics & File Inspection',
                'description' => 'Inspect synthetic SMTP headers (SPF/DKIM/DMARC, From vs Return-Path, MIME encoded-words, domains, IPs).',
                'params' => [
                    ['key' => 'decode_mime_words', 'label' => 'Decode MIME =?UTF-8?...?= Headers', 'type' => 'checkbox', 'default' => true],
                ],
            ],
            [
                'op' => 'strings',
                'name' => 'Strings',
                'category' => 'Forensics & File Inspection',
                'description' => 'Extract printable ASCII strings of minimum length from binary or text artifacts.',
                'params' => [
                    ['key' => 'min_length', 'label' => 'Min Length', 'type' => 'number', 'default' => 4],
                ],
            ],
            [
                'op' => 'gzip',
                'name' => 'Gzip',
                'category' => 'Compression & Text',
                'description' => 'Compress data with standard Gzip (RFC 1952).',
                'params' => [],
            ],
            [
                'op' => 'gunzip',
                'name' => 'Gunzip',
                'category' => 'Compression & Text',
                'description' => 'Decompress Gzip-compressed binary payloads.',
                'params' => [],
            ],
        ];
    }

    /**
     * Execute an ordered CyberChef recipe deterministically in pure PHP.
     * NEVER executes host OS commands or accesses external networks.
     *
     * @param  array<int, array<string, mixed>>  $recipe
     * @return array{
     *     output: string,
     *     output_is_binary: bool,
     *     output_hex_preview: string,
     *     output_length: int,
     *     output_sha256: string,
     *     steps: array<int, array<string, mixed>>,
     *     errors: array<int, string>
     * }
     */
    public function execute(string $input, array $recipe, string $inputEncoding = 'utf8'): array
    {
        $buffer = match ($inputEncoding) {
            'base64' => base64_decode(preg_replace('/\s+/', '', $input) ?? '', true) ?: '',
            'hex' => $this->decodeHexString($input),
            default => $input,
        };

        $steps = [];
        $errors = [];
        $catalog = collect($this->operationCatalog())->keyBy('op');

        foreach ($recipe as $idx => $step) {
            $op = (string) ($step['op'] ?? '');
            $enabled = (bool) ($step['enabled'] ?? true);
            $params = is_array($step['params'] ?? null) ? $step['params'] : [];
            $label = (string) ($catalog->get($op)['name'] ?? $op);

            if (! $enabled) {
                $steps[] = [
                    'index' => $idx + 1,
                    'op' => $op,
                    'label' => $label,
                    'enabled' => false,
                    'byte_length' => strlen($buffer),
                    'output_preview' => '[Skipped — step disabled]',
                    'error' => null,
                ];

                continue;
            }

            try {
                $buffer = $this->applyOperation($op, $buffer, $params);
                $steps[] = [
                    'index' => $idx + 1,
                    'op' => $op,
                    'label' => $label,
                    'enabled' => true,
                    'byte_length' => strlen($buffer),
                    'output_preview' => $this->safePreview($buffer, 240),
                    'error' => null,
                ];
            } catch (\Throwable $e) {
                $msg = 'Step '.($idx + 1)." ({$label}): ".$e->getMessage();
                $errors[] = $msg;
                $steps[] = [
                    'index' => $idx + 1,
                    'op' => $op,
                    'label' => $label,
                    'enabled' => true,
                    'byte_length' => strlen($buffer),
                    'output_preview' => '',
                    'error' => $e->getMessage(),
                ];

                break;
            }
        }

        $isBinary = $this->looksBinary($buffer);
        $displayOutput = $isBinary
            ? '[Binary output: '.strlen($buffer)." bytes — add 'To Hexdump', 'To Hex', 'Detect File Type', or 'Strings' to inspect]\nHex preview: ".strtoupper(bin2hex(substr($buffer, 0, 64)))
            : $buffer;

        return [
            'output' => $displayOutput,
            'raw_output' => $buffer,
            'output_is_binary' => $isBinary,
            'output_hex_preview' => strtoupper(implode(' ', str_split(bin2hex(substr($buffer, 0, 96)), 2))),
            'output_length' => strlen($buffer),
            'output_sha256' => hash('sha256', $buffer),
            'steps' => $steps,
            'errors' => $errors,
        ];
    }

    /**
     * @param  array<string, mixed>  $params
     */
    private function applyOperation(string $op, string $data, array $params): string
    {
        return match ($op) {
            'to_base64' => $this->opToBase64($data, $params),
            'from_base64' => $this->opFromBase64($data, $params),
            'to_hex' => $this->opToHex($data, $params),
            'from_hex' => $this->decodeHexString($data),
            'to_binary' => $this->opToBinary($data, $params),
            'from_binary' => $this->opFromBinary($data),
            'to_decimal' => $this->opToDecimal($data, $params),
            'from_decimal' => $this->opFromDecimal($data),
            'convert_base' => $this->opConvertBase($data, $params),
            'url_encode' => ! empty($params['encode_all']) ? rawurlencode($data) : urlencode($data),
            'url_decode' => ($params['plus_as_space'] ?? true) ? urldecode($data) : rawurldecode($data),
            'from_quoted_printable' => quoted_printable_decode($data),
            'rot13' => $this->opRotateAlpha($data, (int) ($params['amount'] ?? 13)),
            'md5' => hash('md5', $data),
            'sha256' => hash('sha256', $data),
            'sha512' => hash('sha512', $data),
            'hash_compare' => $this->opHashCompare($data, $params),
            'aes_encrypt' => $this->opAesEncrypt($data, $params),
            'aes_decrypt' => $this->opAesDecrypt($data, $params),
            'xor' => $this->opXor($data, $params),
            'regular_expression' => $this->opRegex($data, $params),
            'extract_ips' => $this->opRegex($data, ['preset' => 'ipv4', 'unique' => $params['unique'] ?? true]),
            'extract_emails' => $this->opRegex($data, ['preset' => 'email', 'unique' => $params['unique'] ?? true]),
            'extract_domains' => $this->opRegex($data, ['preset' => 'domain', 'unique' => $params['unique'] ?? true]),
            'defang_urls' => $this->opDefang($data),
            'unique_lines' => $this->opUniqueLines($data),
            'sort_lines' => $this->opSortLines($data, ! empty($params['reverse'])),
            'find_replace' => str_replace((string) ($params['find'] ?? ''), (string) ($params['replace'] ?? ''), $data),
            'from_unix_timestamp' => $this->opFromUnixTimestamp($data, $params),
            'normalize_timestamps' => $this->opNormalizeTimestamps($data, (bool) ($params['sort_chronological'] ?? true)),
            'to_hexdump' => $this->opToHexdump($data, (int) ($params['max_bytes'] ?? 256)),
            'detect_file_type' => $this->opDetectFileType($data, (string) ($params['declared_filename'] ?? '')),
            'parse_email_headers' => $this->opParseEmailHeaders($data, (bool) ($params['decode_mime_words'] ?? true)),
            'strings' => $this->opStrings($data, max(2, (int) ($params['min_length'] ?? 4))),
            'gzip' => gzencode($data) ?: throw new \RuntimeException('Gzip compression failed.'),
            'gunzip' => $this->opGunzip($data),
            default => throw new \InvalidArgumentException("Unsupported CyberChef operation '{$op}'."),
        };
    }

    private function opToBase64(string $data, array $params): string
    {
        $b64 = base64_encode($data);
        if (($params['alphabet'] ?? 'standard') === 'url_safe') {
            return rtrim(strtr($b64, '+/', '-_'), '=');
        }

        return $b64;
    }

    private function opFromBase64(string $data, array $params): string
    {
        $clean = preg_replace('/\s+/', '', trim($data)) ?? '';
        if (($params['alphabet'] ?? 'standard') === 'url_safe') {
            $clean = strtr($clean, '-_', '+/');
            $pad = strlen($clean) % 4;
            if ($pad > 0) {
                $clean .= str_repeat('=', 4 - $pad);
            }
        }
        $decoded = base64_decode($clean, ! empty($params['strict']));
        if ($decoded === false) {
            throw new \InvalidArgumentException('Invalid Base64 input.');
        }

        return $decoded;
    }

    private function opToHex(string $data, array $params): string
    {
        $hex = bin2hex($data);
        if ($params['uppercase'] ?? true) {
            $hex = strtoupper($hex);
        }
        $pairs = $hex === '' ? [] : str_split($hex, 2);

        return match ($params['delimiter'] ?? 'space') {
            'none' => implode('', $pairs),
            'colon' => implode(':', $pairs),
            '0x' => implode(' ', array_map(fn (string $p): string => '0x'.$p, $pairs)),
            default => implode(' ', $pairs),
        };
    }

    private function decodeHexString(string $data): string
    {
        $clean = preg_replace('/0x/i', '', $data) ?? '';
        $clean = preg_replace('/[^0-9a-fA-F]/', '', $clean) ?? '';
        if ($clean === '') {
            return '';
        }
        if (strlen($clean) % 2 !== 0) {
            throw new \InvalidArgumentException('Hex input must contain an even number of hexadecimal characters.');
        }
        $bin = hex2bin($clean);
        if ($bin === false) {
            throw new \InvalidArgumentException('Malformed hexadecimal byte sequence.');
        }

        return $bin;
    }

    private function opToBinary(string $data, array $params): string
    {
        $bits = [];
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $bits[] = str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        return ($params['delimiter'] ?? 'space') === 'none'
            ? implode('', $bits)
            : implode(' ', $bits);
    }

    private function opFromBinary(string $data): string
    {
        $clean = preg_replace('/[^01]/', '', $data) ?? '';
        if ($clean === '') {
            return '';
        }
        if (strlen($clean) % 8 !== 0) {
            throw new \InvalidArgumentException('Binary byte stream length must be a multiple of 8 bits.');
        }
        $out = '';
        foreach (str_split($clean, 8) as $byte) {
            $out .= chr((int) bindec($byte));
        }

        return $out;
    }

    private function opToDecimal(string $data, array $params): string
    {
        $vals = [];
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $vals[] = (string) ord($data[$i]);
        }

        return ($params['delimiter'] ?? 'space') === 'comma'
            ? implode(', ', $vals)
            : implode(' ', $vals);
    }

    private function opFromDecimal(string $data): string
    {
        $tokens = preg_split('/[\s,;]+/', trim($data)) ?: [];
        $out = '';
        foreach ($tokens as $tok) {
            if ($tok === '') {
                continue;
            }
            if (! ctype_digit($tok) || (int) $tok > 255) {
                throw new \InvalidArgumentException("Invalid byte value '{$tok}' (must be 0–255).");
            }
            $out .= chr((int) $tok);
        }

        return $out;
    }

    private function opConvertBase(string $data, array $params): string
    {
        $from = max(2, min(36, (int) ($params['from_base'] ?? 10)));
        $to = max(2, min(36, (int) ($params['to_base'] ?? 2)));

        $lines = preg_split('/\r?\n/', trim($data)) ?: [];
        $out = [];
        foreach ($lines as $line) {
            $tokens = preg_split('/[\s,]+/', trim($line)) ?: [];
            $converted = [];
            foreach ($tokens as $tok) {
                $clean = preg_replace('/^0[xb]/i', '', $tok) ?? '';
                if ($clean === '') {
                    continue;
                }
                $val = base_convert($clean, $from, $to);
                $converted[] = $to === 16 ? strtoupper($val) : $val;
            }
            $out[] = implode(' ', $converted);
        }

        return implode("\n", $out);
    }

    private function opRotateAlpha(string $data, int $shift): string
    {
        $shift = (($shift % 26) + 26) % 26;
        $out = '';
        $len = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($data[$i]);
            if ($c >= 65 && $c <= 90) {
                $out .= chr(65 + (($c - 65 + $shift) % 26));
            } elseif ($c >= 97 && $c <= 122) {
                $out .= chr(97 + (($c - 97 + $shift) % 26));
            } else {
                $out .= $data[$i];
            }
        }

        return $out;
    }

    private function opHashCompare(string $data, array $params): string
    {
        $actual = strtolower(trim($data));
        $expected = strtolower(trim((string) ($params['expected_hash'] ?? '')));
        if ($expected === '') {
            throw new \InvalidArgumentException('Enter a Trusted Reference Hash to compare against.');
        }

        $match = hash_equals($expected, $actual);

        return implode("\n", [
            'Computed Digest : '.$actual,
            'Expected Digest : '.$expected,
            'Integrity Result: '.($match ? 'MATCH — INTEGRITY VERIFIED' : 'MISMATCH — FILE ALTERED OR CORRUPTED'),
        ]);
    }

    private function opAesEncrypt(string $data, array $params): string
    {
        $mode = strtoupper((string) ($params['mode'] ?? 'AES-256-GCM'));
        $rawKey = $this->resolveKeyBytes((string) ($params['key'] ?? ''), (string) ($params['key_encoding'] ?? 'utf8'), 32);
        $ivHex = trim((string) ($params['iv'] ?? ''));

        if ($mode === 'AES-256-GCM') {
            $iv = $this->decodeHexString($ivHex);
            if (strlen($iv) !== 12) {
                throw new \InvalidArgumentException('AES-256-GCM requires a 12-byte (24 hex chars) nonce/IV.');
            }
            $tag = '';
            $cipher = openssl_encrypt($data, 'aes-256-gcm', $rawKey, OPENSSL_RAW_DATA, $iv, $tag, '', 16);
            if ($cipher === false) {
                throw new \RuntimeException('AES-256-GCM encryption failed.');
            }
            $encodedCipher = ($params['output_encoding'] ?? 'hex') === 'base64'
                ? base64_encode($cipher.$tag)
                : strtoupper(bin2hex($cipher)).':'.strtoupper(bin2hex($tag));

            return $encodedCipher;
        }

        if ($mode === 'AES-256-CBC') {
            $iv = $this->decodeHexString($ivHex);
            if (strlen($iv) !== 16) {
                throw new \InvalidArgumentException('AES-256-CBC requires a 16-byte (32 hex chars) IV.');
            }
            $cipher = openssl_encrypt($data, 'aes-256-cbc', $rawKey, OPENSSL_RAW_DATA, $iv);
            if ($cipher === false) {
                throw new \RuntimeException('AES-256-CBC encryption failed.');
            }

            return ($params['output_encoding'] ?? 'hex') === 'base64'
                ? base64_encode($cipher)
                : strtoupper(bin2hex($cipher));
        }

        throw new \InvalidArgumentException("Unsupported AES mode '{$mode}'.");
    }

    private function opAesDecrypt(string $data, array $params): string
    {
        $mode = strtoupper((string) ($params['mode'] ?? 'AES-256-GCM'));
        $rawKey = $this->resolveKeyBytes((string) ($params['key'] ?? ''), (string) ($params['key_encoding'] ?? 'utf8'), 32);
        $ivHex = trim((string) ($params['iv'] ?? ''));
        $inputEnc = (string) ($params['input_encoding'] ?? 'hex');
        $cleanData = trim($data);

        if ($mode === 'AES-256-GCM') {
            $iv = $this->decodeHexString($ivHex);
            if (strlen($iv) !== 12) {
                throw new \InvalidArgumentException('AES-256-GCM requires a 12-byte (24 hex chars) nonce/IV.');
            }

            $tagParam = trim((string) ($params['tag'] ?? ''));
            if ($inputEnc === 'hex' && str_contains($cleanData, ':')) {
                [$cipherPart, $tagPart] = explode(':', $cleanData, 2);
                $cipherRaw = $this->decodeHexString($cipherPart);
                $tagRaw = $tagParam !== '' ? $this->decodeHexString($tagParam) : $this->decodeHexString($tagPart);
            } else {
                $combined = $inputEnc === 'base64'
                    ? (base64_decode(preg_replace('/\s+/', '', $cleanData) ?? '', true) ?: '')
                    : $this->decodeHexString($cleanData);
                if ($tagParam !== '') {
                    $cipherRaw = $combined;
                    $tagRaw = $this->decodeHexString($tagParam);
                } else {
                    if (strlen($combined) < 16) {
                        throw new \InvalidArgumentException('GCM ciphertext+tag payload is too short.');
                    }
                    $cipherRaw = substr($combined, 0, -16);
                    $tagRaw = substr($combined, -16);
                }
            }

            $plain = openssl_decrypt($cipherRaw, 'aes-256-gcm', $rawKey, OPENSSL_RAW_DATA, $iv, $tagRaw);
            if ($plain === false) {
                throw new \InvalidArgumentException('AES-256-GCM decryption failed: authentication tag mismatch or wrong key/nonce.');
            }

            return $plain;
        }

        if ($mode === 'AES-256-CBC') {
            $iv = $this->decodeHexString($ivHex);
            if (strlen($iv) !== 16) {
                throw new \InvalidArgumentException('AES-256-CBC requires a 16-byte (32 hex chars) IV.');
            }
            $cipherRaw = $inputEnc === 'base64'
                ? (base64_decode(preg_replace('/\s+/', '', $cleanData) ?? '', true) ?: '')
                : $this->decodeHexString($cleanData);
            $plain = openssl_decrypt($cipherRaw, 'aes-256-cbc', $rawKey, OPENSSL_RAW_DATA, $iv);
            if ($plain === false) {
                throw new \InvalidArgumentException('AES-256-CBC decryption failed: invalid padding or wrong key/IV.');
            }

            return $plain;
        }

        throw new \InvalidArgumentException("Unsupported AES mode '{$mode}'.");
    }

    private function resolveKeyBytes(string $key, string $encoding, int $requiredBytes): string
    {
        $raw = $encoding === 'hex' ? $this->decodeHexString($key) : $key;
        if (strlen($raw) !== $requiredBytes) {
            throw new \InvalidArgumentException("AES-256 requires a {$requiredBytes}-byte key (got ".strlen($raw).' bytes).');
        }

        return $raw;
    }

    private function opXor(string $data, array $params): string
    {
        $keyStr = (string) ($params['key'] ?? '');
        $keyBytes = ($params['key_encoding'] ?? 'utf8') === 'hex'
            ? $this->decodeHexString($keyStr)
            : $keyStr;

        if ($keyBytes === '') {
            throw new \InvalidArgumentException('Enter a non-empty XOR demonstration key.');
        }

        $out = '';
        $kLen = strlen($keyBytes);
        $dLen = strlen($data);
        for ($i = 0; $i < $dLen; $i++) {
            $out .= chr(ord($data[$i]) ^ ord($keyBytes[$i % $kLen]));
        }

        return $out;
    }

    private function opRegex(string $data, array $params): string
    {
        $preset = (string) ($params['preset'] ?? 'custom');
        $pattern = match ($preset) {
            'ipv4' => '\b(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)\b',
            'email' => '\b[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}\b',
            'sha256' => '\b[a-fA-F0-9]{64}\b',
            'md5' => '\b[a-fA-F0-9]{32}\b',
            'event_id' => '\bEVT-\d{4}-\d{4}\b',
            'domain' => '\b(?:[a-z0-9\-]+\.)+(?:example|test|invalid|local)\b',
            default => trim((string) ($params['pattern'] ?? '')),
        };

        if ($pattern === '') {
            throw new \InvalidArgumentException('Provide a regular expression pattern or choose a built-in preset.');
        }

        $flags = (! empty($params['case_insensitive']) ? 'i' : '').'m';
        $delimiter = '~';
        $escaped = str_replace($delimiter, '\\'.$delimiter, $pattern);
        $fullPattern = $delimiter.$escaped.$delimiter.$flags;

        if (@preg_match_all($fullPattern, $data, $matches) === false) {
            throw new \InvalidArgumentException('Invalid regular expression syntax.');
        }

        $list = $matches[0] ?? [];
        if ($params['unique'] ?? true) {
            $list = array_values(array_unique($list));
        }

        return implode("\n", $list);
    }

    private function opDefang(string $data): string
    {
        $defanged = str_ireplace(['https://', 'http://'], ['hxxps://', 'hxxp://'], $data);

        return preg_replace('/(?<=[A-Za-z0-9])\.(?=[A-Za-z0-9])/', '[.]', $defanged) ?? $defanged;
    }

    private function opUniqueLines(string $data): string
    {
        $lines = array_filter(array_map('trim', preg_split('/\r?\n/', $data) ?: []), fn (string $l): bool => $l !== '');

        return implode("\n", array_values(array_unique($lines)));
    }

    private function opSortLines(string $data, bool $reverse): string
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $data) ?: []), fn (string $l): bool => $l !== ''));
        sort($lines, SORT_STRING);
        if ($reverse) {
            $lines = array_reverse($lines);
        }

        return implode("\n", $lines);
    }

    private function opFromUnixTimestamp(string $data, array $params): string
    {
        $isMs = ($params['units'] ?? 'seconds') === 'milliseconds';
        $lines = preg_split('/\r?\n/', trim($data)) ?: [];
        $out = [];

        foreach ($lines as $line) {
            $replaced = preg_replace_callback('/\b(\d{10,13})\b/', function (array $m) use ($isMs): string {
                $raw = (int) $m[1];
                $sec = ($isMs || strlen($m[1]) === 13) ? (int) floor($raw / 1000) : $raw;
                $dt = (new DateTimeImmutable('@'.$sec))->setTimezone(new DateTimeZone('UTC'));

                return $dt->format('Y-m-d\TH:i:s\Z');
            }, $line);
            $out[] = (string) $replaced;
        }

        return implode("\n", $out);
    }

    private function opNormalizeTimestamps(string $data, bool $sortChronological): string
    {
        $lines = array_values(array_filter(preg_split('/\r?\n/', trim($data)) ?: [], fn (string $l): bool => trim($l) !== ''));
        $normalized = [];

        foreach ($lines as $idx => $line) {
            $utcStamp = null;
            $rest = trim($line);

            // Match Unix epoch (10 digits)
            if (preg_match('/\b(1\d{9})\b/', $line, $m)) {
                $dt = (new DateTimeImmutable('@'.(int) $m[1]))->setTimezone(new DateTimeZone('UTC'));
                $utcStamp = $dt->format('Y-m-d\TH:i:s\Z');
                $rest = trim(preg_replace('/\b1\d{9}\b/', '', $line, 1) ?? $line);
                $rest = ltrim($rest, " \t|-:");
            } elseif (preg_match('/(\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}:\d{2}(?:Z|[+\-]\d{2}:?\d{2}))/', $line, $m)) {
                $dt = (new DateTimeImmutable($m[1]))->setTimezone(new DateTimeZone('UTC'));
                $utcStamp = $dt->format('Y-m-d\TH:i:s\Z');
                $rest = trim(str_replace($m[1], '', $line));
                $rest = ltrim($rest, " \t|-:");
            } elseif (preg_match('/([A-Z][a-z]{2}\s+\d{1,2}\s+\d{4}\s+\d{2}:\d{2}:\d{2}\s+(?:UTC|GMT|[+\-]\d{4}))/', $line, $m)) {
                $dt = (new DateTimeImmutable($m[1]))->setTimezone(new DateTimeZone('UTC'));
                $utcStamp = $dt->format('Y-m-d\TH:i:s\Z');
                $rest = trim(str_replace($m[1], '', $line));
                $rest = ltrim($rest, " \t|-:");
            }

            $normalized[] = [
                'sort_key' => $utcStamp ?? sprintf('9999-99-99T99:99:99Z-%04d', $idx),
                'line' => $utcStamp !== null ? "{$utcStamp} | {$rest}" : $line,
            ];
        }

        if ($sortChronological) {
            usort($normalized, fn (array $a, array $b): int => strcmp($a['sort_key'], $b['sort_key']));
        }

        return implode("\n", array_column($normalized, 'line'));
    }

    private function opToHexdump(string $data, int $maxBytes): string
    {
        $slice = substr($data, 0, max(16, min(2048, $maxBytes)));
        $lines = [];
        $len = strlen($slice);

        for ($offset = 0; $offset < $len; $offset += 16) {
            $chunk = substr($slice, $offset, 16);
            $hexPart = '';
            $asciiPart = '';
            $cLen = strlen($chunk);

            for ($i = 0; $i < 16; $i++) {
                if ($i < $cLen) {
                    $byte = ord($chunk[$i]);
                    $hexPart .= sprintf('%02X ', $byte);
                    $asciiPart .= ($byte >= 32 && $byte <= 126) ? chr($byte) : '.';
                } else {
                    $hexPart .= '   ';
                }
            }

            $lines[] = sprintf('%08X  %-48s |%s|', $offset, trim($hexPart), $asciiPart);
        }

        if (strlen($data) > $len) {
            $lines[] = '... ('.(strlen($data) - $len).' additional bytes truncated for preview)';
        }

        return implode("\n", $lines);
    }

    private function opDetectFileType(string $data, string $declaredFilename): string
    {
        $hexHeader = strtoupper(bin2hex(substr($data, 0, 12)));
        $detected = ['ext' => 'txt', 'type' => 'Plain Text (ASCII/UTF-8)', 'signature' => 'No binary magic header'];

        if (str_starts_with($hexHeader, '89504E470D0A1A0A')) {
            $detected = ['ext' => 'png', 'type' => 'PNG Image', 'signature' => '89 50 4E 47 0D 0A 1A 0A'];
        } elseif (str_starts_with($hexHeader, 'FFD8FF')) {
            $detected = ['ext' => 'jpg', 'type' => 'JPEG Image', 'signature' => 'FF D8 FF'];
        } elseif (str_starts_with($hexHeader, '255044462D')) {
            $detected = ['ext' => 'pdf', 'type' => 'PDF Document', 'signature' => '25 50 44 46 2D (%PDF-)'];
        } elseif (str_starts_with($hexHeader, '504B0304')) {
            $detected = ['ext' => 'zip', 'type' => 'ZIP Archive', 'signature' => '50 4B 03 04 (PK..)'];
        } elseif (str_starts_with($hexHeader, '1F8B08')) {
            $detected = ['ext' => 'gz', 'type' => 'GZIP Compressed Data', 'signature' => '1F 8B 08'];
        } elseif (str_starts_with($hexHeader, '7F454C46')) {
            $detected = ['ext' => 'elf', 'type' => 'ELF Binary', 'signature' => '7F 45 4C 46'];
        }

        $lines = [
            'Detected File Type : '.$detected['type'],
            'Expected Extension : .'.$detected['ext'],
            'Magic Signature    : '.$detected['signature'],
            'Leading Hex Bytes  : '.implode(' ', str_split(substr($hexHeader, 0, 16), 2)),
            'Payload Size       : '.strlen($data).' bytes',
            'SHA-256 Digest     : '.hash('sha256', $data),
        ];

        $declaredExt = strtolower((string) pathinfo($declaredFilename, PATHINFO_EXTENSION));
        if ($declaredExt !== '') {
            $normalizedExt = $declaredExt === 'jpeg' ? 'jpg' : $declaredExt;
            $mismatch = $normalizedExt !== $detected['ext'];
            $lines[] = 'Declared Filename  : '.$declaredFilename.' (.'.$declaredExt.')';
            $lines[] = 'Extension Audit    : '.($mismatch
                ? "MISMATCH DETECTED — Declared .{$declaredExt} but magic bytes identify {$detected['type']} (.{$detected['ext']})"
                : 'CONSISTENT — Extension matches binary file signature');
        }

        return implode("\n", $lines);
    }

    private function opParseEmailHeaders(string $data, bool $decodeMimeWords): string
    {
        $lines = preg_split('/\r?\n/', $data) ?: [];
        $headers = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                break;
            }
            if (preg_match('/^([A-Za-z\-]+):\s*(.*)$/', $line, $m)) {
                $val = trim($m[2]);
                if ($decodeMimeWords) {
                    $val = $this->decodeMimeEncodedWords($val);
                }
                $headers[strtolower($m[1])][] = $val;
            }
        }

        $from = $headers['from'][0] ?? '(not present)';
        $returnPath = $headers['return-path'][0] ?? '(not present)';
        $subject = $headers['subject'][0] ?? '(not present)';
        $auth = $headers['authentication-results'][0] ?? '(not present)';
        $messageId = $headers['message-id'][0] ?? '(not present)';

        preg_match('/@([A-Za-z0-9.\-]+)/', $from, $fromDom);
        preg_match('/@([A-Za-z0-9.\-]+)/', $returnPath, $rpDom);
        $mismatch = ! empty($fromDom[1]) && ! empty($rpDom[1]) && strtolower($fromDom[1]) !== strtolower($rpDom[1]);

        preg_match_all('/\b(?:[a-z0-9\-]+\.)+(?:example|test|invalid|local)\b/i', $data, $domMatches);
        $domains = array_values(array_unique(array_map('strtolower', $domMatches[0] ?? [])));

        preg_match_all('/\b(?:(?:25[0-5]|2[0-4]\d|1?\d?\d)\.){3}(?:25[0-5]|2[0-4]\d|1?\d?\d)\b/', $data, $ipMatches);
        $ips = array_values(array_unique($ipMatches[0] ?? []));

        return implode("\n", [
            '=== SYNTHETIC EMAIL HEADER ANALYSIS ===',
            'From                   : '.$from,
            'Return-Path            : '.$returnPath,
            'Decoded Subject        : '.$subject,
            'Message-ID             : '.$messageId,
            'Authentication-Results : '.$auth,
            'Sender Alignment       : '.($mismatch ? 'MISMATCH (Potential Spoofing: '.($fromDom[1] ?? '').' != '.($rpDom[1] ?? '').')' : 'Aligned'),
            'Observed Domains       : '.($domains !== [] ? implode(', ', $domains) : 'None'),
            'Observed Relay IPs     : '.($ips !== [] ? implode(', ', $ips) : 'None'),
        ]);
    }

    private function decodeMimeEncodedWords(string $value): string
    {
        return (string) preg_replace_callback('/=\?([^?]+)\?([BQ])\?([^?]+)\?=/i', function (array $m): string {
            $enc = strtoupper($m[2]);
            if ($enc === 'B') {
                return base64_decode($m[3], true) ?: $m[0];
            }

            return quoted_printable_decode(str_replace('_', ' ', $m[3]));
        }, $value);
    }

    private function opStrings(string $data, int $minLen): string
    {
        preg_match_all('/[\x20-\x7E]{'.$minLen.',}/', $data, $matches);

        return implode("\n", $matches[0] ?? []);
    }

    private function opGunzip(string $data): string
    {
        $decoded = @gzdecode($data);
        if ($decoded === false) {
            throw new \InvalidArgumentException('Input is not valid Gzip-compressed data.');
        }

        return $decoded;
    }

    private function looksBinary(string $data): bool
    {
        if ($data === '') {
            return false;
        }
        if (str_contains($data, "\0")) {
            return true;
        }

        return ! mb_check_encoding($data, 'UTF-8');
    }

    private function safePreview(string $buffer, int $limit): string
    {
        if ($this->looksBinary($buffer)) {
            return '[Binary '.strlen($buffer).' bytes] '.strtoupper(bin2hex(substr($buffer, 0, 24)));
        }

        return mb_strlen($buffer) > $limit ? mb_substr($buffer, 0, $limit).'…' : $buffer;
    }
}
