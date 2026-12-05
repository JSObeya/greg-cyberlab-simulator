<?php

namespace App\Services\ExamCentre;

use App\Models\ExamCentre\ExamQuestion;
use App\Models\ExamCentre\ExamQuestionCategory;
use App\Models\ExamCentre\ExamQuestionOption;
use App\Models\ExamCentre\ExamQuestionVersion;
use Illuminate\Support\Str;

class ExamCsvImportService
{
    public const GREG_CSV_COLUMNS = [
        'exam_title',
        'duration_minutes',
        'category',
        'subject_name',
        'question_text',
        'option_1',
        'option_2',
        'option_3',
        'option_4',
        'correct_option_index',
        'points',
        'image_path',
        'reading_passage',
    ];

    /**
     * Neutralize spreadsheet formula prefixes (=, +, -, @, tab, CR) so imported or exported
     * CSV cells are NEVER executed as spreadsheet formulas.
     */
    public function neutralizeSpreadsheetFormula(?string $value): string
    {
        $val = trim((string) $value);
        if ($val === '') {
            return '';
        }

        if (preg_match('/^[=+\-@\t\r]/', $val)) {
            return "'".$val;
        }

        return $val;
    }

    /**
     * Parse and validate a UTF-8 CSV string for preview before committing to the database.
     *
     * @return array{valid_rows: array<int, array<string, mixed>>, errors: array<int, array<string, mixed>>, total_rows: int}
     */
    public function previewCsv(string $csvContent): array
    {
        // Strip UTF-8 BOM if present
        $csvContent = (string) preg_replace('/^\xEF\xBB\xBF/', '', $csvContent);

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csvContent);
        rewind($stream);

        $header = fgetcsv($stream);
        if (! is_array($header) || count($header) === 0) {
            fclose($stream);

            return [
                'headers_valid' => false,
                'valid_rows' => [],
                'errors' => [['row' => 1, 'message' => 'CSV file is empty or missing header row.']],
                'duplicates' => [],
                'valid_count' => 0,
                'error_count' => 1,
                'duplicate_count' => 0,
                'total_rows' => 0,
            ];
        }

        $normalizedHeader = array_map(fn ($h) => strtolower(trim((string) $h)), $header);
        $headersValid = in_array('question_text', $normalizedHeader, true) && in_array('subject_name', $normalizedHeader, true);
        $validRows = [];
        $errors = [];
        $duplicates = [];
        $seenInFile = [];
        $rowNum = 1;

        while (($cells = fgetcsv($stream)) !== false) {
            $rowNum++;
            if (count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            $assoc = [];
            foreach ($normalizedHeader as $idx => $col) {
                $assoc[$col] = $this->neutralizeSpreadsheetFormula($cells[$idx] ?? '');
            }

            $rowErrors = [];
            $questionText = $assoc['question_text'] ?? '';
            $subjectName = $assoc['subject_name'] ?? '';
            $qType = strtolower($assoc['question_type'] ?? 'single_mcq') ?: 'single_mcq';
            $pointsRaw = $assoc['points'] ?? '';
            $correctIdxRaw = $assoc['correct_option_index'] ?? '';

            if ($questionText === '') {
                $rowErrors[] = 'Missing required question_text.';
            }
            if ($subjectName === '') {
                $rowErrors[] = 'Missing required subject_name.';
            }
            if (! is_numeric($pointsRaw) || (float) $pointsRaw <= 0) {
                $rowErrors[] = "Invalid points value '{$pointsRaw}' (must be > 0).";
            }

            $options = [
                1 => $assoc['option_1'] ?? '',
                2 => $assoc['option_2'] ?? '',
                3 => $assoc['option_3'] ?? '',
                4 => $assoc['option_4'] ?? '',
            ];

            if ($qType === 'single_mcq') {
                foreach ($options as $i => $optText) {
                    if ($optText === '') {
                        $rowErrors[] = "Missing option_{$i} for 4-option MCQ.";
                    }
                }
                if (! ctype_digit((string) $correctIdxRaw) || (int) $correctIdxRaw < 1 || (int) $correctIdxRaw > 4) {
                    $rowErrors[] = "Invalid correct_option_index '{$correctIdxRaw}' (must be integer 1 to 4).";
                }
            }

            // Duplicate check (in-file & existing DB)
            $dedupeKey = strtolower($subjectName.'|'.$questionText);
            $isDuplicate = false;
            if ($questionText !== '' && isset($seenInFile[$dedupeKey])) {
                $isDuplicate = true;
                $duplicates[] = ['row' => $rowNum, 'question_text' => Str::limit($questionText, 80), 'reason' => 'Duplicate within uploaded CSV'];
            } elseif ($questionText !== '' && ExamQuestion::where('question_text', $questionText)->where('subject_name', $subjectName)->exists()) {
                $isDuplicate = true;
                $duplicates[] = ['row' => $rowNum, 'question_text' => Str::limit($questionText, 80), 'reason' => 'Already exists in Question Bank'];
            }
            $seenInFile[$dedupeKey] = true;

            if ($isDuplicate) {
                continue;
            }

            if ($rowErrors !== []) {
                $errors[] = ['row' => $rowNum, 'message' => implode(' ', $rowErrors), 'question_text' => Str::limit($questionText, 80)];
            } else {
                $validRows[] = [
                    'row' => $rowNum,
                    'exam_title' => $assoc['exam_title'] ?? '',
                    'duration_minutes' => (int) ($assoc['duration_minutes'] ?? 60),
                    'category' => ($assoc['category'] ?? '') ?: 'General Cybersecurity',
                    'subject_name' => $subjectName,
                    'topic' => ($assoc['topic'] ?? '') ?: $subjectName,
                    'question_type' => $qType,
                    'difficulty' => ($assoc['difficulty'] ?? '') ?: 'Intermediate',
                    'question_text' => $questionText,
                    'options' => $options,
                    'correct_option_index' => (int) $correctIdxRaw,
                    'points' => round((float) $pointsRaw, 2),
                    'image_path' => ($assoc['image_path'] ?? '') ?: null,
                    'reading_passage' => ($assoc['reading_passage'] ?? '') ?: null,
                    'explanation' => ($assoc['explanation'] ?? '') ?: null,
                    'tags' => array_values(array_filter(array_map('trim', explode('|', (string) ($assoc['tags'] ?? ''))))),
                ];
            }
        }

        fclose($stream);

        return [
            'headers_valid' => $headersValid,
            'valid_rows' => $validRows,
            'errors' => $errors,
            'duplicates' => $duplicates,
            'valid_count' => count($validRows),
            'error_count' => count($errors),
            'duplicate_count' => count($duplicates),
            'total_rows' => count($validRows) + count($errors) + count($duplicates),
        ];
    }

    /**
     * Commit validated rows into `exam_questions` and `exam_question_options`.
     *
     * @param  array<int, array<string, mixed>>  $validRows
     * @return array<int, ExamQuestion>
     */
    public function commitImport(array $validRows, int $authorUserId, string $status = 'published'): array
    {
        $created = [];

        foreach ($validRows as $row) {
            $catName = (string) ($row['category'] ?: 'General Cybersecurity');
            $cat = ExamQuestionCategory::firstOrCreate(
                ['slug' => Str::slug($catName)],
                ['name' => $catName, 'sort_order' => ExamQuestionCategory::count() + 1]
            );

            $correctIdx = (int) ($row['correct_option_index'] ?? 1);
            $options = (array) ($row['options'] ?? []);
            $correctText = (string) ($options[$correctIdx] ?? '');

            $question = ExamQuestion::create([
                'question_uid' => 'Q-'.strtoupper(Str::random(8)),
                'category_id' => $cat->id,
                'subject_name' => $row['subject_name'],
                'topic' => $row['topic'] ?? $row['subject_name'],
                'question_type' => $row['question_type'] ?? 'single_mcq',
                'difficulty' => $row['difficulty'] ?? 'Intermediate',
                'question_text' => $row['question_text'],
                'media_path' => $row['image_path'] ?? null,
                'reading_passage' => $row['reading_passage'] ?? null,
                'config_json' => ['imported_exam_title' => $row['exam_title'] ?? null],
                'answer_key_json' => [
                    'correct_option_index' => $correctIdx,
                    'correct' => $correctText,
                ],
                'explanation' => $row['explanation'] ?? null,
                'marks' => (float) ($row['points'] ?? 2.0),
                'allow_option_shuffle' => ($row['question_type'] ?? 'single_mcq') === 'single_mcq',
                'tags_json' => $row['tags'] ?? [],
                'author_id' => $authorUserId,
                'reviewer_id' => $status === 'published' ? $authorUserId : null,
                'status' => $status,
                'version_number' => 1,
            ]);

            foreach ($options as $optIdx => $optText) {
                if (trim((string) $optText) === '') {
                    continue;
                }
                ExamQuestionOption::create([
                    'exam_question_id' => $question->id,
                    'option_order' => (int) $optIdx,
                    'label' => chr(64 + (int) $optIdx),
                    'option_text' => (string) $optText,
                    'is_correct' => (int) $optIdx === $correctIdx,
                    'weight' => (int) $optIdx === $correctIdx ? 1.0 : 0.0,
                ]);
            }

            ExamQuestionVersion::create([
                'exam_question_id' => $question->id,
                'version_number' => 1,
                'snapshot_json' => $question->load('options')->toArray(),
                'changelog' => 'Imported via Greg Exam CSV Importer',
                'changed_by' => $authorUserId,
            ]);

            $created[] = $question;
        }

        return $created;
    }

    /**
     * Export questions in Greg CSV compatible format with formula-injection neutralization.
     *
     * @param  iterable<ExamQuestion>  $questions
     */
    public function exportCsv(iterable $questions, string $examTitle = 'Greg Cybersecurity Exam Bank', int $durationMinutes = 60): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, array_merge(self::GREG_CSV_COLUMNS, ['question_type', 'topic', 'difficulty', 'explanation']));

        foreach ($questions as $q) {
            $opts = $q->options->sortBy('option_order')->values();
            $correctIdx = (int) ($q->answer_key_json['correct_option_index'] ?? 1);
            fputcsv($stream, [
                $this->neutralizeSpreadsheetFormula($examTitle),
                $durationMinutes,
                $this->neutralizeSpreadsheetFormula($q->category?->name ?? 'General'),
                $this->neutralizeSpreadsheetFormula($q->subject_name),
                $this->neutralizeSpreadsheetFormula($q->question_text),
                $this->neutralizeSpreadsheetFormula($opts[0]->option_text ?? ''),
                $this->neutralizeSpreadsheetFormula($opts[1]->option_text ?? ''),
                $this->neutralizeSpreadsheetFormula($opts[2]->option_text ?? ''),
                $this->neutralizeSpreadsheetFormula($opts[3]->option_text ?? ''),
                $correctIdx,
                (float) $q->marks,
                $this->neutralizeSpreadsheetFormula($q->media_path ?? ''),
                $this->neutralizeSpreadsheetFormula($q->reading_passage ?? ''),
                $q->question_type,
                $this->neutralizeSpreadsheetFormula($q->topic ?? ''),
                $q->difficulty,
                $this->neutralizeSpreadsheetFormula($q->explanation ?? ''),
            ]);
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
