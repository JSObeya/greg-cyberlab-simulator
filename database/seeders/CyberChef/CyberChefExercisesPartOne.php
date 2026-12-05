<?php

namespace Database\Seeders\CyberChef;

use App\Enums\AssessmentCategory;
use App\Services\CyberChef\CyberChefEngine;

class CyberChefExercisesPartOne
{
    /**
     * @param  array<string, array<string, mixed>>  $samples
     * @return array<int, array<string, mixed>>
     */
    public static function definitions(array $samples, CyberChefEngine $engine): array
    {
        $stdRubric = self::standardRubric();

        // Real deterministic crypto calculations for CC-02, CC-06, CC-07, CC-08
        $cc01Plain = 'Greg & Co. CyberLab Orientation — Safe Sandbox Active';
        $cc01B64 = base64_encode($cc01Plain);

        $cc02Plain = 'AUTHORIZED_TRAINING_NOTICE: Encoding improves transport compatibility, not secrecy.';
        $cc02Encoded = base64_encode('CYBERLAB_MESSAGE_2026: Always verify data before trusting Base64 strings.');

        $cc03Plain = 'GREG-HUB-2026';
        $cc03HexTarget = '53 41 46 45 2D 48 45 58 2D 4C 41 42'; // SAFE-HEX-LAB

        $cc04DecInput = '71 82 69 71'; // GREG
        $cc04BinInput = '01001100 01000001 01000010'; // LAB

        $cc05Url = 'https://portal.greg-corp.example/search?dept=Cyber%20Operations&ref=LAB%2F2026%2305&note=Do%20Not%20Visit%20External%20URLs';
        $cc05Decoded = urldecode($cc05Url);

        $cc06Original = 'Greg & Co. ICT Hub Integrity Statement v1.0';
        $cc06Modified = 'Greg & Co. ICT Hub Integrity Statement v1.1';
        $cc06Md5 = hash('md5', $cc06Original);
        $cc06Sha256 = hash('sha256', $cc06Original);
        $cc06Sha512 = hash('sha512', $cc06Original);
        $cc06ModSha256 = hash('sha256', $cc06Modified);

        // CC-08 real AES-256-GCM authenticated ciphertext computed deterministically
        $cc08Plain = 'CONFIDENTIAL_LAB_DRILL: Rotate training keys quarterly and never reuse GCM nonces.';
        $cc08Key = 'GregHubTrainingKey2026AES256Bit!'; // exactly 32 bytes
        $cc08NonceHex = '00112233445566778899AABB'; // 12 bytes = 24 hex chars
        $cc08EncRes = $engine->execute($cc08Plain, [[
            'op' => 'aes_encrypt',
            'enabled' => true,
            'params' => [
                'mode' => 'AES-256-GCM',
                'key' => $cc08Key,
                'key_encoding' => 'utf8',
                'iv' => $cc08NonceHex,
                'output_encoding' => 'hex',
            ],
        ]]);
        $cc08CipherWithTag = $cc08EncRes['output'];

        return [
            // CC-01
            [
                'exercise_code' => 'CC-01',
                'title' => 'Introduction to CyberChef',
                'slug' => 'cc-01-introduction-to-cyberchef',
                'category' => 'Fundamentals',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 25,
                'summary' => 'Learn to navigate the CyberChef operations catalog, drag operations into a recipe, load approved demonstration text, bake outputs, and capture verifiable evidence.',
                'brief' => "Welcome to the **Greg & Co. CyberChef Practical Laboratory**. CyberChef is the industry-standard data transformation workbench used by security analysts for decoding, hashing, inspection, and forensic triage.\n\nIn this foundational exercise, locate the **To Base64** operation in the left Operations Panel, drag (or click `+`) to place it into the central Recipe Panel, select the approved **Orientation Demonstration Text** dataset (`cc01_demo_text`), execute the recipe (`Bake`), inspect the output and SHA-256 digest, capture an Evidence Card, and complete your worksheet.",
                'objectives' => [
                    'Locate and filter operations inside the CyberChef Operations Catalog.',
                    'Construct and reorder a valid transformation recipe via drag-and-drop.',
                    'Load approved training input data, execute (Bake) a recipe, and inspect output metadata.',
                    'Capture verified recipe evidence and attach it to the practical assessment worksheet.',
                ],
                'required_operations' => ['to_base64'],
                'recommended_operations' => ['to_base64', 'from_base64'],
                'approved_datasets' => [
                    [
                        'key' => 'cc01_demo_text',
                        'label' => 'Orientation Demonstration Text',
                        'encoding' => 'utf8',
                        'description' => 'Harmless orientation message for testing your first CyberChef recipe.',
                        'content' => $cc01Plain,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc01_demo_text'],
                    'required_order' => ['to_base64'],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc01_demo_text', 'exact' => $cc01B64],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Type "Base64" into the Operations search box on the left panel.',
                    'Hint 2: Drag "To Base64" into the Recipe area (or click its + button) and ensure "Orientation Demonstration Text" is selected as Input.',
                    'Hint 3: Click "Bake Recipe", click "Capture Evidence", drag the Evidence Card into your Worksheet, and answer all questions before submitting.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc01_demo_text',
                    'recipe' => [
                        ['op' => 'to_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard']],
                    ],
                    'expected_output' => $cc01B64,
                    'expected_sha256' => hash('sha256', $cc01B64),
                    'teaching_notes' => 'Verify trainee can distinguish Input, Operations, Recipe, Output, and Version History panes.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'Paste the first 16 characters of the Base64 output produced from the Orientation Demonstration Text.',
                        'config' => ['placeholder' => 'e.g., R3JlZyAmIENvLiBD'],
                        'answer_key' => ['contains' => substr($cc01B64, 0, 12)],
                        'max_marks' => 6,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'In CyberChef, in what order are multiple operations in the Recipe panel applied to the Input buffer?',
                        'config' => ['options' => [
                            'Sequentially from top to bottom, passing each step output into the next operation.',
                            'Simultaneously in parallel against separate copies of the input.',
                            'Bottom to top starting from the last dragged operation.',
                            'Randomly depending on the browser memory cache.',
                        ]],
                        'answer_key' => ['correct' => 'Sequentially from top to bottom, passing each step output into the next operation.'],
                        'max_marks' => 4,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach at least 1 captured CyberChef Evidence Card verifying your To Base64 recipe output.',
                        'config' => ['min_items' => 1],
                        'answer_key' => ['min_items' => 1],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain why inspecting intermediate step outputs and storing recipe versions helps cybersecurity analysts maintain repeatable forensic documentation.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Discuss repeatability, step verification, audit trail, evidence integrity...'],
                        'answer_key' => ['keywords' => ['repeat', 'verify', 'audit', 'step', 'evidence', 'recipe', 'forensic', 'integrity']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-02
            [
                'exercise_code' => 'CC-02',
                'title' => 'Base64 Encoding and Decoding',
                'slug' => 'cc-02-base64-encoding-and-decoding',
                'category' => 'Data Encoding',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 30,
                'summary' => 'Construct Base64 encoding and decoding recipes, verify lossless round-trip conversion, and explain why encoding does not provide confidentiality.',
                'brief' => "Security analysts routinely encounter Base64 inside HTTP headers, MIME attachments, configuration blobs, and log fields.\n\n1. Load **Sample Encoded Message** (`cc02_encoded_msg`) and decode it with **From Base64**; capture an Evidence Card.\n2. Load **Plaintext Transport Notice** (`cc02_plain_notice`), encode it using **To Base64**, then add **From Base64** underneath to verify lossless round-trip conversion (or capture both encode and decode evidence).\n3. Complete the worksheet explaining why Base64 is **encoding** and NOT encryption.",
                'objectives' => [
                    'Decode Base64 strings accurately using CyberChef.',
                    'Verify lossless round-trip encoding and decoding of harmless text.',
                    'Distinguish reversible public encoding schemes from cryptographic confidentiality.',
                ],
                'required_operations' => ['from_base64', 'to_base64'],
                'recommended_operations' => ['from_base64', 'to_base64'],
                'approved_datasets' => [
                    [
                        'key' => 'cc02_encoded_msg',
                        'label' => 'Sample Encoded Message (Base64)',
                        'encoding' => 'utf8',
                        'description' => 'Harmless Base64-encoded message for decoding.',
                        'content' => $cc02Encoded,
                    ],
                    [
                        'key' => 'cc02_plain_notice',
                        'label' => 'Plaintext Transport Notice',
                        'encoding' => 'utf8',
                        'description' => 'Harmless text for Base64 round-trip encoding verification.',
                        'content' => $cc02Plain,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc02_encoded_msg', 'cc02_plain_notice'],
                    'required_order' => ['from_base64'],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc02_encoded_msg', 'contains_all' => ['CYBERLAB_MESSAGE_2026', 'verify data before trusting Base64']],
                        ['dataset_key' => 'cc02_plain_notice', 'contains_all' => [base64_encode($cc02Plain)]],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Select "Sample Encoded Message", drag "From Base64" into the recipe, click Bake, and click Capture Evidence.',
                    'Hint 2: Next select "Plaintext Transport Notice", replace the recipe with "To Base64", click Bake, and Capture Evidence so both datasets are verified.',
                    'Hint 3: Notice that Base64 uses no secret key—anyone can immediately reverse it.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc02_encoded_msg',
                    'recipe' => [
                        ['op' => 'from_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard', 'strict' => false]],
                    ],
                    'secondary_recipe' => [
                        'dataset_key' => 'cc02_plain_notice',
                        'recipe' => [
                            ['op' => 'to_base64', 'enabled' => true, 'params' => ['alphabet' => 'standard']],
                        ],
                        'expected_output' => base64_encode($cc02Plain),
                    ],
                    'expected_output' => 'CYBERLAB_MESSAGE_2026: Always verify data before trusting Base64 strings.',
                    'teaching_notes' => 'Emphasize that Base64 increases payload size by ~33% and uses "=" padding; it provides zero confidentiality because no secret key is required.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What identifier prefix appeared when you decoded Sample Encoded Message?',
                        'config' => ['placeholder' => 'e.g., CYBERLAB_MESSAGE_...'],
                        'answer_key' => ['contains' => 'CYBERLAB_MESSAGE_2026'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'Why does Base64 encoding fail to provide confidentiality for sensitive credentials?',
                        'config' => ['options' => [
                            'It uses a public, deterministic alphabet with no secret key, so anyone can decode it instantly.',
                            'It only works on numeric digits and drops special characters.',
                            'It compresses passwords permanently so they cannot be recovered.',
                            'It requires an active internet connection to decode.',
                        ]],
                        'answer_key' => ['correct' => 'It uses a public, deterministic alphabet with no secret key, so anyone can decode it instantly.'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for BOTH decoded message and encoded notice.',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain the difference between encoding (Base64) and encryption (AES-256-GCM) in protecting data in transit or at rest.',
                        'config' => ['min_words' => 12, 'placeholder' => 'Explain key requirement, confidentiality vs transport compatibility...'],
                        'answer_key' => ['keywords' => ['key', 'confidential', 'reversible', 'public', 'encrypt', 'transport', 'secret']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-03
            [
                'exercise_code' => 'CC-03',
                'title' => 'Hexadecimal and ASCII Conversion',
                'slug' => 'cc-03-hexadecimal-and-ascii-conversion',
                'category' => 'Data Encoding',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 30,
                'summary' => 'Convert between ASCII strings and hexadecimal byte pairs, interpret individual hex bytes, and compare formatted representations.',
                'brief' => "Hexadecimal (Base-16) is the primary notation used in packet captures, memory dumps, and file signature headers because each byte (8 bits) maps cleanly to exactly **two hex characters** (`00` to `FF`).\n\n1. Select **Fictional Hex Byte Sequence** (`cc03_hex_stream`) and decode it with **From Hex** to recover the ASCII text; capture an Evidence Card.\n2. Select **ASCII Asset Tag** (`cc03_ascii_tag`) and convert it with **To Hex** (Space delimiter); capture an Evidence Card and inspect individual ASCII byte codes (e.g., `0x47` = `'G'`).",
                'objectives' => [
                    'Convert ASCII strings to hexadecimal byte sequences with configurable delimiters.',
                    'Decode hexadecimal byte pairs back into readable ASCII strings.',
                    'Interpret individual hex byte values using the ASCII table.',
                ],
                'required_operations' => ['from_hex', 'to_hex'],
                'recommended_operations' => ['from_hex', 'to_hex'],
                'approved_datasets' => [
                    [
                        'key' => 'cc03_hex_stream',
                        'label' => 'Fictional Hex Byte Sequence',
                        'encoding' => 'utf8',
                        'description' => 'Space-delimited hex byte sequence representing an ASCII label.',
                        'content' => $cc03HexTarget,
                    ],
                    [
                        'key' => 'cc03_ascii_tag',
                        'label' => 'ASCII Asset Tag',
                        'encoding' => 'utf8',
                        'description' => 'Fictional Greg & Co. asset identifier to encode into Hex.',
                        'content' => $cc03Plain,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc03_hex_stream', 'cc03_ascii_tag'],
                    'required_order' => ['from_hex'],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc03_hex_stream', 'exact' => 'SAFE-HEX-LAB'],
                        ['dataset_key' => 'cc03_ascii_tag', 'contains_all' => ['47', '52', '45', '47', '2D', '48', '55', '42']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Load "Fictional Hex Byte Sequence", add "From Hex" (Auto delimiter), Bake, and Capture Evidence.',
                    'Hint 2: Load "ASCII Asset Tag", replace with "To Hex" (Space delimiter, Uppercase), Bake, and Capture Evidence.',
                    'Hint 3: Hex byte 0x2D corresponds to decimal 45, which is the ASCII hyphen "-".',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc03_hex_stream',
                    'recipe' => [
                        ['op' => 'from_hex', 'enabled' => true, 'params' => ['delimiter' => 'auto']],
                    ],
                    'secondary_recipe' => [
                        'dataset_key' => 'cc03_ascii_tag',
                        'recipe' => [
                            ['op' => 'to_hex', 'enabled' => true, 'params' => ['delimiter' => 'space', 'uppercase' => true]],
                        ],
                        'expected_output' => '47 52 45 47 2D 48 55 42 2D 32 30 32 36',
                    ],
                    'expected_output' => 'SAFE-HEX-LAB',
                    'teaching_notes' => 'Highlight that uppercase ASCII A-Z runs 0x41–0x5A and digits 0-9 run 0x30–0x39.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What exact ASCII string was recovered from Fictional Hex Byte Sequence?',
                        'config' => ['placeholder' => 'Enter decoded string...'],
                        'answer_key' => ['contains' => 'SAFE-HEX-LAB'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'short_text',
                        'prompt' => 'What two-character hex byte represents the hyphen "-" character in both datasets?',
                        'config' => ['placeholder' => 'e.g., 2D'],
                        'answer_key' => ['contains' => '2d'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for both From Hex and To Hex conversions.',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Why do packet analyzers and forensic tools prefer hexadecimal over raw binary when displaying byte streams?',
                        'config' => ['min_words' => 10, 'placeholder' => 'Explain byte readability, 2 hex digits per 8-bit byte, compact inspection...'],
                        'answer_key' => ['keywords' => ['byte', 'compact', 'readable', 'bit', 'two', 'binary', 'hex']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-04
            [
                'exercise_code' => 'CC-04',
                'title' => 'Binary and Decimal Conversion',
                'slug' => 'cc-04-binary-and-decimal-conversion',
                'category' => 'Data Encoding',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 30,
                'summary' => 'Convert numeric bases, decimal byte values, and 8-bit binary streams, and clearly distinguish mathematical radix conversion from ASCII text encoding.',
                'brief' => "Beginners frequently confuse **numeric radix conversion** (converting the number `65` in base 10 to `1000001` in base 2) with **character byte encoding** (interpreting byte `65` as ASCII `'A'`, or encoding the two text characters `'6'` and `'5'` as `54 53`).\n\n1. Select **Decimal Byte Sequence** (`cc04_decimal_bytes`) and run **From Decimal** to recover the ASCII word; capture Evidence.\n2. Select **8-Bit Binary Text** (`cc04_binary_text`) and run **From Binary** to decode it; capture Evidence.\n3. Select **Decimal Port Numbers** (`cc04_port_numbers`) and run **Convert Base (Radix)** from Base `10` to Base `2` to observe pure numeric base conversion; capture Evidence.",
                'objectives' => [
                    'Decode unsigned decimal byte sequences and 8-bit binary sequences into ASCII text.',
                    'Perform pure mathematical radix conversion between Base-10 and Base-2.',
                    'Distinguish numeric base conversion from character text encoding.',
                ],
                'required_operations' => ['from_decimal', 'from_binary', 'convert_base'],
                'recommended_operations' => ['from_decimal', 'from_binary', 'to_binary', 'to_decimal', 'convert_base'],
                'approved_datasets' => [
                    [
                        'key' => 'cc04_decimal_bytes',
                        'label' => 'Decimal Byte Sequence',
                        'encoding' => 'utf8',
                        'description' => 'Four unsigned decimal byte values representing ASCII letters.',
                        'content' => $cc04DecInput,
                    ],
                    [
                        'key' => 'cc04_binary_text',
                        'label' => '8-Bit Binary Text',
                        'encoding' => 'utf8',
                        'description' => 'Three 8-bit binary bytes representing ASCII text.',
                        'content' => $cc04BinInput,
                    ],
                    [
                        'key' => 'cc04_port_numbers',
                        'label' => 'Decimal Port Numbers (Numeric)',
                        'encoding' => 'utf8',
                        'description' => 'Numeric TCP port numbers (22, 80, 443) for pure Base-10 to Base-2 radix conversion.',
                        'content' => '22 80 443',
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc04_decimal_bytes', 'cc04_binary_text', 'cc04_port_numbers'],
                    'required_order' => [],
                    'required_params' => [
                        ['op' => 'convert_base', 'param' => 'from_base', 'equals' => '10'],
                        ['op' => 'convert_base', 'param' => 'to_base', 'equals' => '2'],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc04_decimal_bytes', 'exact' => 'GREG'],
                        ['dataset_key' => 'cc04_binary_text', 'exact' => 'LAB'],
                        ['dataset_key' => 'cc04_port_numbers', 'contains_all' => ['10110', '1010000', '110111011']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Run "From Decimal" on "Decimal Byte Sequence" -> captures "GREG".',
                    'Hint 2: Run "From Binary" on "8-Bit Binary Text" -> captures "LAB".',
                    'Hint 3: Run "Convert Base (Radix)" (From Base 10 -> To Base 2) on "Decimal Port Numbers" -> 22 becomes 10110, 80 becomes 1010000, 443 becomes 110111011.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc04_port_numbers',
                    'recipe' => [
                        ['op' => 'convert_base', 'enabled' => true, 'params' => ['from_base' => 10, 'to_base' => 2]],
                    ],
                    'expected_output' => '10110 1010000 110111011',
                    'teaching_notes' => 'Verify trainee distinguishes numeric value 80 (1010000 in binary) from ASCII characters "8" (00111000) and "0" (00110000).',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'table',
                        'prompt' => 'Record the converted output for each dataset.',
                        'config' => [
                            'columns' => ['Dataset', 'Operation Used', 'Converted Output'],
                            'rows' => [
                                ['Decimal Byte Sequence', 'From Decimal', ''],
                                ['8-Bit Binary Text', 'From Binary', ''],
                                ['Decimal Port 443', 'Convert Base (10->2)', ''],
                            ],
                        ],
                        'answer_key' => ['expected_values' => ['GREG', 'LAB', '110111011']],
                        'max_marks' => 6,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'What is the key difference between converting the number 65 from Base-10 to Base-2 versus running "To Binary" on the text string "65"?',
                        'config' => ['options' => [
                            'Base conversion represents the single integer value 65 (1000001), whereas "To Binary" encodes two ASCII characters "6" (0x36) and "5" (0x35).',
                            'Both operations always output the exact same bit sequence.',
                            'To Binary only works on prime numbers.',
                            'Base conversion strips leading zeros while text encoding encrypts them.',
                        ]],
                        'answer_key' => ['correct' => 'Base conversion represents the single integer value 65 (1000001), whereas "To Binary" encodes two ASCII characters "6" (0x36) and "5" (0x35).'],
                        'max_marks' => 4,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach all 3 Evidence Cards (From Decimal, From Binary, and Convert Base).',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain when an analyst should use numeric base conversion versus ASCII/UTF-8 byte decoding during log or packet analysis.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Contrast integer flags/ports/masks against human-readable text strings...'],
                        'answer_key' => ['keywords' => ['number', 'ascii', 'text', 'byte', 'base', 'radix', 'character']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-05
            [
                'exercise_code' => 'CC-05',
                'title' => 'URL Encoding and Decoding',
                'slug' => 'cc-05-url-encoding-and-decoding',
                'category' => 'Web & Threat Triage',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 30,
                'summary' => 'Safely decode percent-encoded reserved-domain URLs offline, inspect query parameters and URI components, and defang indicators without visiting any URL.',
                'brief' => "Threat analysts frequently inspect obfuscated query strings containing percent-encoded bytes (`%20`, `%2F`, `%23`). **SAFETY RULE: Never click or visit suspicious URLs in a browser**—always decode and defang them offline inside CyberChef.\n\n1. Select **Encoded Reserved-Domain URL** (`cc05_encoded_url`).\n2. Apply **URL Decode** to reveal the exact query string parameters, then optionally chain **Defang URL / Indicators** so the link is safe to paste into an incident report.\n3. Capture your decoded output as Evidence and answer the URL structure questions.",
                'objectives' => [
                    'Decode percent-encoded URI components offline without making network requests.',
                    'Identify scheme, host, path, and query parameters in a decoded URL.',
                    'Apply safe indicator defanging for incident documentation.',
                ],
                'required_operations' => ['url_decode'],
                'recommended_operations' => ['url_decode', 'defang_urls', 'url_encode'],
                'approved_datasets' => [
                    [
                        'key' => 'cc05_encoded_url',
                        'label' => 'Encoded Reserved-Domain URL (.example)',
                        'encoding' => 'utf8',
                        'description' => 'Harmless RFC 2606 .example URL with percent-encoded query parameters. Do NOT visit.',
                        'content' => $cc05Url,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc05_encoded_url'],
                    'required_order' => ['url_decode'],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc05_encoded_url', 'contains_all' => ['dept=Cyber Operations', 'ref=LAB/2026#05', 'Do Not Visit External URLs']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Load "Encoded Reserved-Domain URL" and drag "URL Decode" into the recipe.',
                    'Hint 2: Observe what %20 (space), %2F (/), and %23 (#) decode into.',
                    'Hint 3: You can also add "Defang URL / Indicators" after URL Decode when preparing safe report artifacts.',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc05_encoded_url',
                    'recipe' => [
                        ['op' => 'url_decode', 'enabled' => true, 'params' => ['plus_as_space' => true]],
                    ],
                    'expected_output' => $cc05Decoded,
                    'teaching_notes' => 'Reinforce RFC 3986 percent-encoding (%XX) and mandatory offline triage without browser navigation.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'What is the decoded value of the "ref" query parameter?',
                        'config' => ['placeholder' => 'e.g., LAB/...'],
                        'answer_key' => ['contains' => 'LAB/2026#05'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'matching',
                        'prompt' => 'Match each percent-encoded token with its decoded ASCII character.',
                        'config' => [
                            'pairs' => [
                                ['left' => '%20', 'options' => ['Space', 'Forward Slash (/)', 'Hash / Fragment (#)']],
                                ['left' => '%2F', 'options' => ['Space', 'Forward Slash (/)', 'Hash / Fragment (#)']],
                                ['left' => '%23', 'options' => ['Space', 'Forward Slash (/)', 'Hash / Fragment (#)']],
                            ],
                        ],
                        'answer_key' => [
                            '%20' => 'Space',
                            '%2F' => 'Forward Slash (/)',
                            '%23' => 'Hash / Fragment (#)',
                        ],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach the Evidence Card showing the decoded URL output.',
                        'config' => ['min_items' => 1],
                        'answer_key' => ['min_items' => 1],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Why must analysts decode and defang suspicious URLs offline rather than pasting them into a live browser?',
                        'config' => ['min_words' => 10, 'placeholder' => 'Discuss drive-by downloads, tracking beacons, credential phishing, defanging...'],
                        'answer_key' => ['keywords' => ['offline', 'defang', 'browser', 'phishing', 'click', 'network', 'beacon', 'safe']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-06
            [
                'exercise_code' => 'CC-06',
                'title' => 'Cryptographic Hash Analysis',
                'slug' => 'cc-06-cryptographic-hash-analysis',
                'category' => 'Cryptography & Integrity',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 35,
                'summary' => 'Generate MD5, SHA-256, and SHA-512 digests of harmless statements, observe the avalanche effect from a 1-character change, and explain MD5 security weaknesses.',
                'brief' => "Cryptographic hash functions map arbitrary data to fixed-length digests used for integrity verification and forensic indexing.\n\n1. Load **Integrity Statement v1.0** (`cc06_statement_v1`) and compute its **MD5**, **SHA2 (SHA-256)**, and **SHA2 (SHA-512)** digests (capturing Evidence Cards for each).\n2. Load **Integrity Statement v1.1** (`cc06_statement_v1_1` — differing by a single character!) and compute its **SHA-256** digest to witness the cryptographic **avalanche effect**.\n3. Compare digest lengths and explain why MD5 is unsuitable for modern security integrity.",
                'objectives' => [
                    'Compute deterministic MD5 (128-bit), SHA-256 (256-bit), and SHA-512 (512-bit) digests.',
                    'Demonstrate the avalanche effect caused by a single-character input change.',
                    'Explain collision attacks and why MD5 is deprecated for cryptographic integrity.',
                ],
                'required_operations' => ['md5', 'sha256', 'sha512'],
                'recommended_operations' => ['md5', 'sha256', 'sha512'],
                'approved_datasets' => [
                    [
                        'key' => 'cc06_statement_v1',
                        'label' => 'Integrity Statement v1.0',
                        'encoding' => 'utf8',
                        'description' => 'Original harmless statement.',
                        'content' => $cc06Original,
                    ],
                    [
                        'key' => 'cc06_statement_v1_1',
                        'label' => 'Integrity Statement v1.1 (1-Char Change)',
                        'encoding' => 'utf8',
                        'description' => 'Same statement with "v1.0" changed to "v1.1" to demonstrate avalanche effect.',
                        'content' => $cc06Modified,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc06_statement_v1', 'cc06_statement_v1_1'],
                    'required_order' => [],
                    'required_params' => [],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc06_statement_v1', 'exact' => $cc06Md5],
                        ['dataset_key' => 'cc06_statement_v1', 'exact' => $cc06Sha256],
                        ['dataset_key' => 'cc06_statement_v1', 'exact' => $cc06Sha512],
                        ['dataset_key' => 'cc06_statement_v1_1', 'exact' => $cc06ModSha256],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Run MD5, then SHA2 (SHA-256), then SHA2 (SHA-512) individually on "Integrity Statement v1.0", capturing an Evidence Card after each Bake.',
                    'Hint 2: Switch input to "Integrity Statement v1.1", run SHA2 (SHA-256), Bake, and Capture Evidence.',
                    'Hint 3: Count the hex characters: MD5 = 32 chars (128 bits), SHA-256 = 64 chars (256 bits), SHA-512 = 128 chars (512 bits).',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc06_statement_v1',
                    'recipe' => [
                        ['op' => 'sha256', 'enabled' => true, 'params' => []],
                    ],
                    'expected_output' => $cc06Sha256,
                    'expected_digests' => [
                        'v1_md5' => $cc06Md5,
                        'v1_sha256' => $cc06Sha256,
                        'v1_sha512' => $cc06Sha512,
                        'v1_1_sha256' => $cc06ModSha256,
                    ],
                    'teaching_notes' => 'Highlight that hashing is one-way (not encryption) and MD5 suffers from practical chosen-prefix collision attacks.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'table',
                        'prompt' => 'Record the digest lengths (in hex characters) and first 8 hex characters of each computed hash for v1.0.',
                        'config' => [
                            'columns' => ['Algorithm', 'Hex Length', 'First 8 Hex Chars (v1.0)'],
                            'rows' => [
                                ['MD5', '', ''],
                                ['SHA-256', '', ''],
                                ['SHA-512', '', ''],
                            ],
                        ],
                        'answer_key' => ['expected_values' => ['32', '64', '128', substr($cc06Sha256, 0, 8)]],
                        'max_marks' => 6,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'Why is MD5 considered cryptographically broken for verifying file authenticity against an active adversary?',
                        'config' => ['options' => [
                            'Practical collision attacks allow two different files to produce the exact same MD5 digest.',
                            'MD5 hashes can be decrypted back into the original file using a Base64 key.',
                            'MD5 outputs variable-length digests that grow with file size.',
                            'MD5 cannot hash files larger than 1 megabyte.',
                        ]],
                        'answer_key' => ['correct' => 'Practical collision attacks allow two different files to produce the exact same MD5 digest.'],
                        'max_marks' => 4,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for MD5, SHA-256 (v1.0 and v1.1), and SHA-512.',
                        'config' => ['min_items' => 3],
                        'answer_key' => ['min_items' => 3],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Describe what happened to the SHA-256 digest when "v1.0" changed to "v1.1" (avalanche effect) and why this property matters in digital forensics.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Explain avalanche effect, tamper detection, chain of custody...'],
                        'answer_key' => ['keywords' => ['avalanche', 'completely', 'tamper', 'change', 'integrity', 'forensic', 'collision']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-07
            [
                'exercise_code' => 'CC-07',
                'title' => 'File Integrity Verification',
                'slug' => 'cc-07-file-integrity-verification',
                'category' => 'Cryptography & Integrity',
                'difficulty' => 'Foundation',
                'estimated_minutes' => 35,
                'summary' => 'Verify local harmless policy and backup files against trusted SHA-256 checksums, detect subtle tampering, and document integrity verdicts.',
                'brief' => "Greg & Co. ICT Hub published trusted SHA-256 reference checksums for two baseline configuration files:\n\n- **Trusted `policy_baseline_v2.1.txt` SHA-256:** `{$samples['cc07_policy_original']['sha256']}`\n- **Trusted `backup_schedule.txt` SHA-256:** `{$samples['cc07_backup_config']['sha256']}`\n\nThree local candidate files (`Candidate File A`, `Candidate File B`, `Candidate File C`) are provided in the Approved Datasets / Local Artifacts list. Chain **SHA2 (SHA-256)** followed by **Compare Checksum** to determine which files remain intact and which file was tampered with!",
                'objectives' => [
                    'Compute SHA-256 checksums of local harmless training files.',
                    'Compare generated digests against trusted reference hashes.',
                    'Identify subtly modified files and submit evidence-backed integrity conclusions.',
                ],
                'required_operations' => ['sha256', 'hash_compare'],
                'recommended_operations' => ['sha256', 'hash_compare'],
                'approved_datasets' => [
                    [
                        'key' => 'cc07_policy_original',
                        'label' => $samples['cc07_policy_original']['label'],
                        'encoding' => 'utf8',
                        'artifact_key' => 'cc07_policy_original',
                        'description' => 'Local file candidate A (Policy Baseline).',
                        'content' => $samples['cc07_policy_original']['content_utf8'],
                    ],
                    [
                        'key' => 'cc07_policy_tampered',
                        'label' => $samples['cc07_policy_tampered']['label'],
                        'encoding' => 'utf8',
                        'artifact_key' => 'cc07_policy_tampered',
                        'description' => 'Local file candidate B (Policy Baseline Copy).',
                        'content' => $samples['cc07_policy_tampered']['content_utf8'],
                    ],
                    [
                        'key' => 'cc07_backup_config',
                        'label' => $samples['cc07_backup_config']['label'],
                        'encoding' => 'utf8',
                        'artifact_key' => 'cc07_backup_config',
                        'description' => 'Local file candidate C (Backup Schedule).',
                        'content' => $samples['cc07_backup_config']['content_utf8'],
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [
                    ['key' => 'cc07_policy_original', 'filename' => $samples['cc07_policy_original']['filename'], 'size_bytes' => $samples['cc07_policy_original']['size_bytes']],
                    ['key' => 'cc07_policy_tampered', 'filename' => $samples['cc07_policy_tampered']['filename'], 'size_bytes' => $samples['cc07_policy_tampered']['size_bytes']],
                    ['key' => 'cc07_backup_config', 'filename' => $samples['cc07_backup_config']['filename'], 'size_bytes' => $samples['cc07_backup_config']['size_bytes']],
                ],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc07_policy_original', 'cc07_policy_tampered'],
                    'required_order' => ['sha256', 'hash_compare'],
                    'required_params' => [
                        ['op' => 'hash_compare', 'param' => 'expected_hash', 'equals' => $samples['cc07_policy_original']['sha256']],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc07_policy_original', 'contains_all' => ['MATCH — INTEGRITY VERIFIED']],
                        ['dataset_key' => 'cc07_policy_tampered', 'contains_all' => ['MISMATCH — FILE ALTERED']],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: Build the recipe: Step 1 = "SHA2 (SHA-256)", Step 2 = "Compare Checksum".',
                    'Hint 2: Paste the trusted policy SHA-256 reference into Compare Checksum -> Trusted Reference Hash.',
                    'Hint 3: Run and Capture Evidence on BOTH Candidate File A (MATCH) and Candidate File B (MISMATCH). Inspect Candidate File B to see Max-Failed-Logins was altered from 5 to 9!',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc07_policy_tampered',
                    'recipe' => [
                        ['op' => 'sha256', 'enabled' => true, 'params' => []],
                        ['op' => 'hash_compare', 'enabled' => true, 'params' => ['expected_hash' => $samples['cc07_policy_original']['sha256']]],
                    ],
                    'expected_output' => 'MISMATCH — FILE ALTERED OR CORRUPTED (Max-Failed-Logins changed from 5 to 9)',
                    'trusted_hashes' => [
                        'cc07_policy_original' => $samples['cc07_policy_original']['sha256'],
                        'cc07_policy_tampered' => $samples['cc07_policy_tampered']['sha256'],
                        'cc07_backup_config' => $samples['cc07_backup_config']['sha256'],
                    ],
                    'teaching_notes' => 'Candidate A and C match trusted references; Candidate B has a 1-digit security downgrade (Max-Failed-Logins: 9).',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'dropdown',
                        'prompt' => 'Which candidate file FAILED SHA-256 integrity verification?',
                        'config' => ['options' => [
                            'Candidate File A (policy_baseline_v2.1.txt)',
                            'Candidate File B (policy_baseline_copy.txt)',
                            'Candidate File C (backup_schedule.txt)',
                            'All three files matched',
                        ]],
                        'answer_key' => ['correct' => 'Candidate File B (policy_baseline_copy.txt)'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'short_text',
                        'prompt' => 'Inspect the altered file content: what specific policy setting was weakened inside the tampered file?',
                        'config' => ['placeholder' => 'e.g., Max-Failed-Logins changed to 9'],
                        'answer_key' => ['contains' => '9'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards showing both the verified MATCH (File A) and detected MISMATCH (File B).',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain why trusted checksums must be distributed over a separate integrity-protected channel (or digitally signed) rather than stored alongside an unprotected file.',
                        'config' => ['min_words' => 10, 'placeholder' => 'Explain attacker replacing both file and hash, digital signatures, separate channel...'],
                        'answer_key' => ['keywords' => ['attacker', 'replace', 'channel', 'sign', 'trust', 'tamper', 'verify']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],

            // CC-08
            [
                'exercise_code' => 'CC-08',
                'title' => 'Symmetric Encryption (AES-256-GCM)',
                'slug' => 'cc-08-symmetric-encryption',
                'category' => 'Cryptography & Integrity',
                'difficulty' => 'Intermediate',
                'estimated_minutes' => 40,
                'summary' => 'Perform authenticated AES-256-GCM encryption and decryption using training-only keys and nonces, verify plaintext recovery, and explain key/nonce hygiene and unauthenticated mode risks.',
                'brief' => "Modern symmetric encryption requires **Authenticated Encryption with Associated Data (AEAD)** such as **AES-256-GCM**, which protects both **confidentiality** and **ciphertext integrity** via an authentication tag.\n\n**Training-Only Parameters (NEVER use in production):**\n- **Mode:** `AES-256-GCM`\n- **32-byte UTF-8 Key:** `{$cc08Key}`\n- **12-byte Hex Nonce (IV):** `{$cc08NonceHex}`\n\n1. Load **Lab Plaintext Drill** (`cc08_plaintext`) and encrypt it with **AES Encrypt** (`AES-256-GCM`, UTF-8 key, Hex IV, Hex output); capture Evidence.\n2. Load **Authenticated Ciphertext + GCM Tag** (`cc08_ciphertext`) and decrypt it with **AES Decrypt** (`AES-256-GCM`) to verify exact plaintext recovery; capture Evidence.\n3. Explain why unauthenticated modes like raw CBC without a MAC are vulnerable to tampering/padding-oracle attacks, and why GCM nonces must never be reused with the same key.",
                'objectives' => [
                    'Encrypt and decrypt harmless plaintext using authenticated AES-256-GCM.',
                    'Verify exact plaintext recovery and GCM authentication tag enforcement.',
                    'Explain proper symmetric key management, nonce uniqueness, and limitations of unauthenticated CBC mode.',
                ],
                'required_operations' => ['aes_encrypt', 'aes_decrypt'],
                'recommended_operations' => ['aes_encrypt', 'aes_decrypt'],
                'approved_datasets' => [
                    [
                        'key' => 'cc08_plaintext',
                        'label' => 'Lab Plaintext Drill',
                        'encoding' => 'utf8',
                        'description' => 'Harmless training plaintext for AES-256-GCM encryption.',
                        'content' => $cc08Plain,
                    ],
                    [
                        'key' => 'cc08_ciphertext',
                        'label' => 'Authenticated Ciphertext:Tag (Hex)',
                        'encoding' => 'utf8',
                        'description' => 'Deterministic AES-256-GCM ciphertext:tag payload for decryption verification.',
                        'content' => $cc08CipherWithTag,
                    ],
                ],
                'default_recipe' => [],
                'artifacts' => [],
                'expected_outputs' => [
                    'required_dataset_keys' => ['cc08_plaintext', 'cc08_ciphertext'],
                    'required_order' => [],
                    'required_params' => [
                        ['op' => 'aes_encrypt', 'param' => 'mode', 'equals' => 'AES-256-GCM'],
                        ['op' => 'aes_encrypt', 'param' => 'key', 'equals' => $cc08Key],
                        ['op' => 'aes_encrypt', 'param' => 'iv', 'equals' => $cc08NonceHex],
                        ['op' => 'aes_decrypt', 'param' => 'mode', 'equals' => 'AES-256-GCM'],
                    ],
                    'deterministic_checks' => [
                        ['dataset_key' => 'cc08_plaintext', 'exact' => $cc08CipherWithTag],
                        ['dataset_key' => 'cc08_ciphertext', 'exact' => $cc08Plain],
                    ],
                ],
                'rubric_config' => $stdRubric,
                'hints' => [
                    'Hint 1: On "Lab Plaintext Drill", drag "AES Encrypt", set Mode=AES-256-GCM, Key Format=UTF-8, Key='.$cc08Key.', IV='.$cc08NonceHex.', Output=Hex, Bake, and Capture Evidence.',
                    'Hint 2: On "Authenticated Ciphertext:Tag (Hex)", use "AES Decrypt" with the exact same AES-256-GCM key and IV (the tag after ":" is automatically parsed!), Bake, and Capture Evidence.',
                    'Hint 3: Try altering 1 hex character in the ciphertext to see AES-256-GCM reject tampered data!',
                ],
                'instructor_reference_solution' => [
                    'dataset_key' => 'cc08_ciphertext',
                    'recipe' => [
                        ['op' => 'aes_decrypt', 'enabled' => true, 'params' => [
                            'mode' => 'AES-256-GCM',
                            'key' => $cc08Key,
                            'key_encoding' => 'utf8',
                            'iv' => $cc08NonceHex,
                            'tag' => '',
                            'input_encoding' => 'hex',
                        ]],
                    ],
                    'expected_output' => $cc08Plain,
                    'expected_ciphertext_hex' => $cc08CipherWithTag,
                    'teaching_notes' => 'Emphasize AEAD (AES-GCM), unique nonces per key, secure key vaults/KMS, and why unauthenticated CBC permits silent tampering/padding-oracle attacks.',
                ],
                'questions' => [
                    [
                        'section_key' => 'observations',
                        'question_type' => 'short_text',
                        'prompt' => 'Paste the recovered plaintext prefix after decrypting Authenticated Ciphertext:Tag.',
                        'config' => ['placeholder' => 'e.g., CONFIDENTIAL_LAB_DRILL...'],
                        'answer_key' => ['contains' => 'CONFIDENTIAL_LAB_DRILL'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'analysis',
                        'question_type' => 'mcq',
                        'prompt' => 'Why is AES-256-GCM preferred over raw unauthenticated AES-256-CBC?',
                        'config' => ['options' => [
                            'AES-256-GCM provides built-in integrity/authenticity verification via an authentication tag, rejecting tampered ciphertext.',
                            'AES-256-GCM does not require a secret key.',
                            'AES-256-CBC cannot encrypt strings longer than 16 bytes.',
                            'AES-256-GCM allows unlimited nonce reuse safely.',
                        ]],
                        'answer_key' => ['correct' => 'AES-256-GCM provides built-in integrity/authenticity verification via an authentication tag, rejecting tampered ciphertext.'],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::WORKSHEET->value,
                    ],
                    [
                        'section_key' => 'evidence',
                        'question_type' => 'evidence_drop',
                        'prompt' => 'Attach Evidence Cards for both AES-256-GCM Encryption and Decryption.',
                        'config' => ['min_items' => 2],
                        'answer_key' => ['min_items' => 2],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::EVIDENCE->value,
                    ],
                    [
                        'section_key' => 'interpretation',
                        'question_type' => 'long_text',
                        'prompt' => 'Explain two essential operational key-handling rules for AES-256-GCM (covering key storage/rotation and nonce uniqueness).',
                        'config' => ['min_words' => 12, 'placeholder' => 'Discuss never reusing IV/nonce with same key, secure KMS/vault storage, key rotation...'],
                        'answer_key' => ['keywords' => ['nonce', 'reuse', 'key', 'rotate', 'vault', 'kms', 'secret', 'tamper']],
                        'max_marks' => 5,
                        'assessment_category' => AssessmentCategory::RECOMMENDATIONS->value,
                    ],
                ],
            ],
        ];
    }

    /**
     * Common 100-mark CyberChef scoring rubric (10 / 20 / 25 / 25 / 20).
     *
     * @return array<string, mixed>
     */
    public static function standardRubric(): array
    {
        return [
            'mode' => 'common',
            'total_marks' => 100,
            'categories' => [
                'input_identification' => ['label' => 'Correct Input Identification', 'max_marks' => 10],
                'operation_selection' => ['label' => 'Operation Selection', 'max_marks' => 20],
                'recipe_construction' => ['label' => 'Recipe Construction & Parameters', 'max_marks' => 25],
                'output_accuracy' => ['label' => 'Output Accuracy', 'max_marks' => 25],
                'interpretation_worksheet' => ['label' => 'Interpretation & Worksheet', 'max_marks' => 20],
            ],
        ];
    }
}
