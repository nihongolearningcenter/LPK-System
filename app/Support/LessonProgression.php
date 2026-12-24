<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class LessonProgression
{
    /**
     * Evaluate sequential lock/unlock and passing-grade completion for all published
     * lessons and assignments accessible to a given student.
     *
     * @return array{
     *   classIds: Collection,
     *   lessons: Collection,
     *   submissions: Collection,
     *   lessonStates: array<int, array<string, mixed>>,
     *   allTasks: Collection,
     *   taskStates: array<int, array<string, mixed>>
     * }
     */
    public static function forStudent(User $user): array
    {
        $classIds = $user->classes()->pluck('classes.id');

        $hasLessonSortOrder = Schema::hasColumn('lessons', 'sort_order');
        $hasAssignmentLessonId = Schema::hasColumn('assignments', 'lesson_id');
        $hasAssignmentQuestions = Schema::hasTable('assignment_questions');
        $hasClassLessonPivot = Schema::hasTable('class_lesson');

        $withRelations = ['subject', 'author'];
        if ($hasAssignmentLessonId) {
            $withRelations['assignments'] = function ($q) use ($classIds) {
                $q->where('is_published', true)
                  ->whereIn('class_id', $classIds)
                  ->orderBy('id');
            };
        }

        $lessonsQuery = Lesson::with($withRelations)
            ->where('is_published', true)
            ->where(function ($q) use ($classIds, $hasClassLessonPivot) {
                $q->whereIn('class_id', $classIds)
                  ->orWhereNull('class_id');
                if ($hasClassLessonPivot) {
                    $q->orWhereHas('classes', function ($cq) use ($classIds) {
                        $cq->whereIn('classes.id', $classIds);
                    });
                }
            });

        if ($hasLessonSortOrder) {
            $lessonsQuery->orderBy('sort_order');
        }

        $lessons = $lessonsQuery->orderBy('id')->get();

        $submissions = $user->submissions()
            ->get()
            ->keyBy('assignment_id');

        $lessonStates = [];

        foreach ($lessons->groupBy('subject_id') as $groupLessons) {
            $ordered = $groupLessons->values();

            foreach ($ordered as $idx => $lesson) {
                $lessonPassing = $lesson->passing_grade !== null ? (float) $lesson->passing_grade : null;
                $tasks = $hasAssignmentLessonId ? $lesson->assignments : collect();

                $taskStatuses = $tasks->map(function (Assignment $task) use ($submissions, $lessonPassing) {
                    $required = (float) ($task->passing_grade ?? $lessonPassing ?? 70);
                    $sub = $submissions->get($task->id);
                    $score = ($sub && $sub->score !== null) ? (float) $sub->score : null;
                    $graded = $sub && $sub->status === 'graded' && $score !== null;
                    $passed = $graded && $score >= $required;

                    return [
                        'assignment'     => $task,
                        'submission'     => $sub,
                        'required_score' => $required,
                        'score'          => $score,
                        'graded'         => $graded,
                        'passed'         => $passed,
                    ];
                });

                if ($taskStatuses->isNotEmpty()) {
                    $requiredScore = (float) $taskStatuses->max('required_score');
                    $passed = $taskStatuses->every(fn ($st) => $st['passed']);
                    $gradedScores = $taskStatuses->filter(fn ($st) => $st['graded'])->pluck('score');
                    $currentScore = $gradedScores->isNotEmpty() ? (float) $gradedScores->avg() : null;
                } else {
                    $requiredScore = $lessonPassing ?? 70.0;
                    $passed = false;
                    $currentScore = null;
                }

                $isUnlocked = true;
                $lockReason = null;

                if ($idx > 0) {
                    $prevLesson = $ordered[$idx - 1];
                    $prevState = $lessonStates[$prevLesson->id];
                    $gatingEnabled = (bool) $lesson->is_locked || ($prevLesson->passing_grade !== null);

                    if ($gatingEnabled && ! $prevState['is_completed']) {
                        $isUnlocked = false;
                        $minFormatted = self::formatScore($prevState['required_score']);
                        $lockReason = "Terkunci: Selesaikan tugas pada materi \"{$prevLesson->title}\" dengan nilai minimal {$minFormatted} (Passing Grade) untuk membuka materi ini.";
                    }
                }

                $lessonStates[$lesson->id] = [
                    'sequence'       => $idx + 1,
                    'is_unlocked'    => $isUnlocked,
                    'is_completed'   => $passed,
                    'lock_reason'    => $lockReason,
                    'required_score' => $requiredScore,
                    'current_score'  => $currentScore,
                    'tasks'          => $taskStatuses,
                ];
            }
        }

        $taskRelations = [
            'classRoom',
            'subject',
            'submissions' => function ($q) use ($user) {
                $q->where('student_id', $user->id);
            },
        ];
        if ($hasAssignmentLessonId) {
            $taskRelations[] = 'lesson';
        }

        $tasksQuery = Assignment::with($taskRelations);
        if ($hasAssignmentQuestions) {
            $tasksQuery->withCount('questions');
        }

        $tasksQuery->where('is_published', true)
            ->whereIn('class_id', $classIds);

        if ($hasAssignmentLessonId) {
            $tasksQuery->orderByRaw('lesson_id IS NULL ASC');
        }

        $allTasks = $tasksQuery->orderBy('id')->get();

        $taskStates = [];
        foreach ($allTasks->groupBy('class_id') as $classTasks) {
            $orderedTasks = $classTasks->values();

            foreach ($orderedTasks as $tIdx => $task) {
                $lessonState = ($hasAssignmentLessonId && $task->lesson_id) ? ($lessonStates[$task->lesson_id] ?? null) : null;
                $isUnlocked = $lessonState ? (bool) $lessonState['is_unlocked'] : true;
                $lockReason = $lessonState['lock_reason'] ?? null;

                if ($isUnlocked && $tIdx > 0 && ($task->is_locked ?? false)) {
                    $prevTask = $orderedTasks[$tIdx - 1];
                    $prevTaskState = $taskStates[$prevTask->id] ?? null;
                    if ($prevTaskState && ! $prevTaskState['is_passed']) {
                        $isUnlocked = false;
                        $minPrev = self::formatScore($prevTaskState['required_score']);
                        $lockReason = "Terkunci: Selesaikan \"{$prevTask->title}\" dengan nilai minimal {$minPrev} (Passing Grade) untuk membuka tugas ini.";
                    }
                }

                $taskLesson = $hasAssignmentLessonId ? $task->lesson : null;
                $part1RequiredScore = (float) ($task->part1_passing_grade ?? $task->passing_grade ?? $taskLesson?->passing_grade ?? 70);
                $requiredScore = (float) ($task->passing_grade ?? $task->part1_passing_grade ?? $taskLesson?->passing_grade ?? 70);
                $sub = $submissions->get($task->id);
                $hasPart1 = $hasAssignmentQuestions && ((int) ($task->questions_count ?? 0) > 0);
                $part1Passed = $hasPart1 ? (bool) ($sub?->part1_passed ?? false) : true;
                $part2Unlocked = $isUnlocked && $part1Passed;
                $part2Submitted = (bool) ($sub && ($sub->part2_submitted_at || $sub->part2_photo || $sub->part2_recording || $sub->file_submission));

                $score = ($sub && $sub->score !== null) ? (float) $sub->score : null;
                $passed = $sub
                    && $sub->status === 'graded'
                    && $score !== null
                    && $score >= $requiredScore
                    && $part1Passed;

                $taskStates[$task->id] = [
                    'is_unlocked'          => $isUnlocked,
                    'lock_reason'          => $lockReason,
                    'required_score'       => $requiredScore,
                    'part1_required_score' => $part1RequiredScore,
                    'submission'           => $sub,
                    'has_part1'            => $hasPart1,
                    'part1_passed'         => $part1Passed,
                    'part1_score'          => $sub?->part1_score !== null ? (float) $sub->part1_score : null,
                    'part2_unlocked'       => $part2Unlocked,
                    'part2_submitted'      => $part2Submitted,
                    'is_passed'            => $passed,
                ];
            }
        }

        return [
            'classIds'     => $classIds,
            'lessons'      => $lessons,
            'submissions'  => $submissions,
            'lessonStates' => $lessonStates,
            'allTasks'     => $allTasks,
            'taskStates'   => $taskStates,
        ];
    }

    public static function stateForLesson(User $user, Lesson $lesson): array
    {
        $data = self::forStudent($user);

        return $data['lessonStates'][$lesson->id] ?? [
            'sequence'       => 1,
            'is_unlocked'    => true,
            'is_completed'   => false,
            'lock_reason'    => null,
            'required_score' => $lesson->passing_grade !== null ? (float) $lesson->passing_grade : 70.0,
            'current_score'  => null,
            'tasks'          => collect(),
        ];
    }

    public static function stateForAssignment(User $user, Assignment $assignment): array
    {
        $data = self::forStudent($user);

        if (isset($data['taskStates'][$assignment->id])) {
            return $data['taskStates'][$assignment->id];
        }

        $hasPart1 = $assignment->questions()->exists();
        $sub = $data['submissions']->get($assignment->id);
        $part1Passed = $hasPart1 ? (bool) ($sub?->part1_passed ?? false) : true;

        return [
            'is_unlocked'          => true,
            'lock_reason'          => null,
            'required_score'       => (float) ($assignment->passing_grade ?? $assignment->part1_passing_grade ?? 70),
            'part1_required_score' => (float) ($assignment->part1_passing_grade ?? $assignment->passing_grade ?? 70),
            'submission'           => $sub,
            'has_part1'            => $hasPart1,
            'part1_passed'         => $part1Passed,
            'part1_score'          => $sub?->part1_score !== null ? (float) $sub->part1_score : null,
            'part2_unlocked'       => $part1Passed,
            'part2_submitted'      => (bool) ($sub && ($sub->part2_submitted_at || $sub->part2_photo || $sub->part2_recording || $sub->file_submission)),
            'is_passed'            => false,
        ];
    }

    public static function formatScore(float|int|string|null $score): string
    {
        if ($score === null) {
            return '70';
        }

        $formatted = number_format((float) $score, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    }
}
