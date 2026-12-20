<?php

namespace App\Support;

use App\Models\Assignment;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Support\Collection;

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

        $lessons = Lesson::with([
            'subject',
            'author',
            'assignments' => function ($q) use ($classIds) {
                $q->where('is_published', true)
                  ->whereIn('class_id', $classIds)
                  ->orderBy('id');
            },
        ])
            ->where('is_published', true)
            ->where(function ($q) use ($classIds) {
                $q->whereIn('class_id', $classIds)
                  ->orWhereNull('class_id');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $submissions = $user->submissions()
            ->get()
            ->keyBy('assignment_id');

        $lessonStates = [];

        foreach ($lessons->groupBy('subject_id') as $groupLessons) {
            $ordered = $groupLessons->values();

            foreach ($ordered as $idx => $lesson) {
                $lessonPassing = $lesson->passing_grade !== null ? (float) $lesson->passing_grade : null;
                $tasks = $lesson->assignments;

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

        $allTasks = Assignment::with(['classRoom', 'subject', 'lesson', 'submissions' => function ($q) use ($user) {
            $q->where('student_id', $user->id);
        }])
            ->where('is_published', true)
            ->whereIn('class_id', $classIds)
            ->orderByRaw('lesson_id IS NULL ASC')
            ->orderBy('id')
            ->get();

        $taskStates = [];
        foreach ($allTasks as $task) {
            $lessonState = $task->lesson_id ? ($lessonStates[$task->lesson_id] ?? null) : null;
            $isUnlocked = $lessonState ? (bool) $lessonState['is_unlocked'] : true;
            $lockReason = $lessonState['lock_reason'] ?? null;
            $requiredScore = (float) ($task->passing_grade ?? $task->lesson?->passing_grade ?? 70);
            $sub = $submissions->get($task->id);
            $score = ($sub && $sub->score !== null) ? (float) $sub->score : null;
            $passed = $sub && $sub->status === 'graded' && $score !== null && $score >= $requiredScore;

            $taskStates[$task->id] = [
                'is_unlocked'    => $isUnlocked,
                'lock_reason'    => $lockReason,
                'required_score' => $requiredScore,
                'submission'     => $sub,
                'is_passed'      => $passed,
            ];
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

        return $data['taskStates'][$assignment->id] ?? [
            'is_unlocked'    => true,
            'lock_reason'    => null,
            'required_score' => (float) ($assignment->passing_grade ?? 70),
            'submission'     => $data['submissions']->get($assignment->id),
            'is_passed'      => false,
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
