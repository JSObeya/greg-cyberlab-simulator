<?php

namespace App\Services\Lms;

use App\Models\AssessmentResult;
use App\Models\CohortLaboratoryAssignment;
use App\Models\Course;
use App\Models\ExamCentre\Examination;
use App\Models\ExamCentre\ExamResult;
use App\Models\Laboratory;
use App\Models\Lms\LmsAssignment;
use App\Models\Lms\LmsAssignmentSubmission;
use App\Models\Lms\LmsLesson;
use App\Models\Lms\LmsQuiz;
use App\Models\Lms\LmsQuizAttempt;
use App\Models\Lms\LmsTraineeCompetency;
use App\Models\Trainee;
use InvalidArgumentException;

class LmsGradebookService
{
    /**
     * Default 100% assessment weight distribution across all 8 LMS grading pillars.
     *
     * @return array<string, int>
     */
    public function defaultWeights(): array
    {
        return [
            'theory_quiz' => 10,
            'assignment' => 15,
            'practical_lab' => 25,
            'cyberchef' => 10,
            'mid_course_exam' => 10,
            'final_exam' => 15,
            'capstone' => 10,
            'competency' => 5,
        ];
    }

    /**
     * Validate that configurable weights are non-negative numbers summing strictly to 100.
     *
     * @param  array<string, mixed>  $weights
     * @return array<string, float>
     */
    public function validateWeights(array $weights): array
    {
        $allowedKeys = array_keys($this->defaultWeights());
        $clean = [];
        $sum = 0.0;

        foreach ($allowedKeys as $key) {
            $val = isset($weights[$key]) ? round((float) $weights[$key], 2) : 0.0;
            if ($val < 0 || $val > 100) {
                throw new InvalidArgumentException("Weight for '{$key}' must be between 0 and 100.");
            }
            $clean[$key] = $val;
            $sum += $val;
        }

        if (abs($sum - 100.0) > 0.01) {
            throw new InvalidArgumentException("Assessment weights must total exactly 100% (got {$sum}%).");
        }

        return $clean;
    }

    /**
     * Compute a trainee's unified gradebook record for a course across all 8 integrated sources,
     * deduplicating assessments and distinguishing missing, ungraded, and explicit zero scores.
     *
     * @return array<string, mixed>
     */
    public function computeTraineeCourseGrade(Course $course, Trainee $trainee): array
    {
        $weights = $course->gradebook_weights_json ?: $this->defaultWeights();
        $items = [];
        $seenKeys = [];

        $addUniqueItem = function (string $uniqueKey, array $item) use (&$items, &$seenKeys): void {
            if (isset($seenKeys[$uniqueKey])) {
                return; // Prevent duplicate counting of the same assessment
            }
            $seenKeys[$uniqueKey] = true;
            $items[] = $item;
        };

        // 1. Assignments
        $assignments = LmsAssignment::where('course_id', $course->id)->where('is_published', true)->get();
        $subsByAssign = LmsAssignmentSubmission::whereIn('lms_assignment_id', $assignments->pluck('id'))
            ->where('trainee_id', $trainee->id)
            ->get()
            ->keyBy('lms_assignment_id');

        foreach ($assignments as $asgn) {
            $sub = $subsByAssign->get($asgn->id);
            if ($sub === null) {
                $state = 'missing';
                $pct = null;
            } elseif ($sub->status !== 'graded' && $sub->score === null) {
                $state = 'ungraded';
                $pct = null;
            } elseif ((float) $sub->score === 0.0) {
                $state = 'zero';
                $pct = 0.0;
            } else {
                $state = 'graded';
                $pct = $asgn->max_marks > 0 ? round(((float) $sub->score / (float) $asgn->max_marks) * 100, 2) : 0.0;
            }

            $addUniqueItem("assignment:{$asgn->id}", [
                'source_key' => "assignment:{$asgn->id}",
                'category' => 'assignment',
                'title' => $asgn->title,
                'score' => $sub?->score !== null ? (float) $sub->score : null,
                'max_score' => (float) $asgn->max_marks,
                'percentage' => $pct,
                'state' => $state,
            ]);
        }

        // 2. Quizzes, Mid-Course Exams, Final Exams & Capstones
        $quizzes = LmsQuiz::where('course_id', $course->id)->where('is_published', true)->get();
        $attemptsByQuiz = LmsQuizAttempt::whereIn('lms_quiz_id', $quizzes->pluck('id'))
            ->where('trainee_id', $trainee->id)
            ->orderByDesc('percentage')
            ->get()
            ->groupBy('lms_quiz_id');

        foreach ($quizzes as $quiz) {
            $best = $attemptsByQuiz->get($quiz->id)?->first();
            $cat = in_array($quiz->quiz_type, ['theory_quiz', 'mid_course_exam', 'final_exam', 'capstone'], true)
                ? $quiz->quiz_type
                : 'theory_quiz';

            if ($best === null) {
                $state = 'missing';
                $pct = null;
            } elseif ($best->score === null) {
                $state = 'ungraded';
                $pct = null;
            } elseif ((float) $best->score === 0.0) {
                $state = 'zero';
                $pct = 0.0;
            } else {
                $state = 'graded';
                $pct = (float) $best->percentage;
            }

            $addUniqueItem("quiz:{$quiz->id}", [
                'source_key' => "quiz:{$quiz->id}",
                'category' => $cat,
                'title' => $quiz->title,
                'score' => $best?->score !== null ? (float) $best->score : null,
                'max_score' => (float) $quiz->max_marks,
                'percentage' => $pct,
                'state' => $state,
            ]);
        }

        // 3. Practical Simulation Labs & CyberChef Exercises (course-owned, lesson-linked blocks, OR cohort-assigned!)
        $lessonLinkedLabIds = LmsLesson::where('course_id', $course->id)
            ->get(['blocks_json'])
            ->flatMap(function (LmsLesson $lesson) {
                return collect($lesson->blocks_json ?? [])
                    ->filter(fn ($block) => is_array($block)
                        && in_array($block['type'] ?? '', ['practical_lab_link', 'cyberchef_link'], true)
                        && ! empty($block['reference_id']))
                    ->pluck('reference_id');
            })
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique();

        $cohortAssignedLabIds = CohortLaboratoryAssignment::whereHas(
            'cohort',
            fn ($q) => $q->where('course_id', $course->id)
        )->pluck('laboratory_id');

        $extraLabIds = $lessonLinkedLabIds->merge($cohortAssignedLabIds)->unique()->values();

        $labs = Laboratory::where('is_published', true)
            ->where(function ($q) use ($course, $extraLabIds): void {
                $q->where('course_id', $course->id);
                if ($extraLabIds->isNotEmpty()) {
                    $q->orWhereIn('id', $extraLabIds);
                }
            })
            ->get();

        $labResults = AssessmentResult::where('trainee_id', $trainee->id)
            ->whereIn('laboratory_id', $labs->pluck('id'))
            ->orderByDesc('percentage')
            ->get()
            ->groupBy('laboratory_id');

        foreach ($labs as $lab) {
            $best = $labResults->get($lab->id)?->first();
            $cat = $lab->lab_type === 'cyberchef' ? 'cyberchef' : 'practical_lab';

            if ($best === null) {
                continue; // Only count attempted/assigned labs in active gradebook items to keep percentages meaningful
            }

            $state = (float) $best->total_score === 0.0 ? 'zero' : 'graded';
            $addUniqueItem("lab:{$lab->id}", [
                'source_key' => "lab:{$lab->id}",
                'category' => $cat,
                'title' => "{$lab->lab_code}: {$lab->title}",
                'score' => (float) $best->total_score,
                'max_score' => (float) $best->max_score,
                'percentage' => (float) $best->percentage,
                'state' => $state,
            ]);
        }

        // 3b. Formal Examination Centre Released Results (authoritative ExamResult integration!)
        $courseExams = Examination::where('course_id', $course->id)
            ->where('status', 'published')
            ->where('exam_mode', '!=', 'practice')
            ->get();

        $examResultsByExam = ExamResult::where('trainee_id', $trainee->id)
            ->where('is_released', true)
            ->whereIn('examination_id', $courseExams->pluck('id'))
            ->orderByDesc('percentage')
            ->get()
            ->groupBy('examination_id');

        foreach ($courseExams as $exam) {
            $bestExam = $examResultsByExam->get($exam->id)?->first();
            if ($bestExam === null) {
                continue;
            }
            $state = (float) $bestExam->total_score === 0.0 ? 'zero' : 'graded';
            $addUniqueItem("exam_centre:{$exam->id}", [
                'source_key' => "exam_centre:{$exam->id}",
                'category' => 'final_exam',
                'title' => "{$exam->exam_code}: {$exam->title}",
                'score' => (float) $bestExam->total_score,
                'max_score' => (float) $bestExam->max_score,
                'percentage' => (float) $bestExam->percentage,
                'state' => $state,
            ]);
        }

        // 4. Instructor Competency Assessments
        $compRecords = LmsTraineeCompetency::with('competency')
            ->where('trainee_id', $trainee->id)
            ->get();

        foreach ($compRecords as $rec) {
            if ($rec->competency === null) {
                continue;
            }
            $mappedCourses = $rec->competency->mapped_course_ids_json ?? [];
            if ($mappedCourses !== [] && ! in_array($course->id, $mappedCourses, true)) {
                continue;
            }
            $state = $rec->status === 'not_started' ? 'missing' : ($rec->score === null ? 'ungraded' : ((float) $rec->score === 0.0 ? 'zero' : 'graded'));
            $addUniqueItem("competency:{$rec->lms_competency_id}", [
                'source_key' => "competency:{$rec->lms_competency_id}",
                'category' => 'competency',
                'title' => "{$rec->competency->code}: {$rec->competency->title}",
                'score' => $rec->score !== null ? (float) $rec->score : null,
                'max_score' => 100.0,
                'percentage' => $rec->score !== null ? (float) $rec->score : null,
                'state' => $state,
            ]);
        }

        // Aggregate weighted averages per category
        $byCategory = [];
        $weightedScoreSum = 0.0;
        $activeWeightSum = 0.0;

        foreach ($weights as $cat => $weight) {
            $catItems = array_values(array_filter($items, fn ($i) => $i['category'] === $cat));
            $scoredItems = array_values(array_filter($catItems, fn ($i) => in_array($i['state'], ['graded', 'zero'], true)));

            $avg = count($scoredItems) > 0
                ? round(array_sum(array_column($scoredItems, 'percentage')) / count($scoredItems), 2)
                : null;

            if ($avg !== null && $weight > 0) {
                $weightedScoreSum += ($avg * ($weight / 100));
                $activeWeightSum += $weight;
            }

            $byCategory[$cat] = [
                'weight' => (float) $weight,
                'average' => $avg,
                'count_total' => count($catItems),
                'count_graded' => count($scoredItems),
                'count_missing' => count(array_filter($catItems, fn ($i) => $i['state'] === 'missing')),
                'count_ungraded' => count(array_filter($catItems, fn ($i) => $i['state'] === 'ungraded')),
                'count_zero' => count(array_filter($catItems, fn ($i) => $i['state'] === 'zero')),
            ];
        }

        $finalWeighted = $activeWeightSum > 0
            ? round(($weightedScoreSum / ($activeWeightSum / 100)), 2)
            : 0.0;

        // Check mandatory practical competencies
        $mandatoryIds = $course->mandatory_competency_ids_json ?? [];
        $mandatoryMet = true;
        if ($mandatoryIds !== []) {
            $competentCount = LmsTraineeCompetency::where('trainee_id', $trainee->id)
                ->whereIn('lms_competency_id', $mandatoryIds)
                ->where('status', 'competent')
                ->count();
            $mandatoryMet = $competentCount >= count($mandatoryIds);
        }

        $minPassing = (int) ($course->min_passing_score ?: 70);
        $passed = $finalWeighted >= $minPassing && $mandatoryMet && $activeWeightSum > 0;

        return [
            'trainee_id' => $trainee->id,
            'trainee_name' => $trainee->user?->name ?? "Trainee #{$trainee->id}",
            'trainee_code' => $trainee->trainee_code,
            'weights' => $weights,
            'categories' => $byCategory,
            'items' => $items,
            'final_score' => $finalWeighted,
            'min_passing_score' => $minPassing,
            'mandatory_competencies_met' => $mandatoryMet,
            'passed' => $passed,
        ];
    }
}
