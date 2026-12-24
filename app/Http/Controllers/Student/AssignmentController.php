<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Submission;
use App\Support\DocumentDisplayHelper;
use App\Support\LessonProgression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AssignmentController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $progression = LessonProgression::forStudent($user);

        return view('student.tugas.index', [
            'assignments' => $progression['allTasks'],
            'taskStates'  => $progression['taskStates'],
        ]);
    }

    public function show(Assignment $assignment)
    {
        $user = Auth::user();
        $this->authorizeStudentAssignment($user, $assignment);

        $state = LessonProgression::stateForAssignment($user, $assignment);

        if (! $state['is_unlocked']) {
            return redirect()->route('student.materi.index')
                ->with('error', $state['lock_reason'] ?? 'Tugas ini masih terkunci.');
        }

        $submission = $state['submission'] ?? Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $assignment->load(['classRoom', 'subject', 'lesson', 'questions']);

        return view('student.tugas.show', [
            'assignment'        => $assignment,
            'submission'        => $submission,
            'taskState'         => $state,
            'requiredScore'     => $state['required_score'],
            'part1Required'     => $state['part1_required_score'],
            'isPassed'          => $state['is_passed'],
            'attachmentDisplay' => DocumentDisplayHelper::describe($assignment->file_attachment),
        ]);
    }

    public function displayAttachment(Assignment $assignment)
    {
        $user = Auth::user();
        $this->authorizeStudentAssignment($user, $assignment);

        $state = LessonProgression::stateForAssignment($user, $assignment);
        if (! $state['is_unlocked']) {
            abort(403, $state['lock_reason'] ?? 'Tugas ini masih terkunci.');
        }

        return $this->serveProtectedInlineFile($assignment->file_attachment, $assignment->title);
    }

    public function displaySubmissionMedia(Assignment $assignment, string $type)
    {
        $user = Auth::user();
        $this->authorizeStudentAssignment($user, $assignment);

        $submission = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->firstOrFail();

        $path = match ($type) {
            'photo'     => $submission->part2_photo,
            'recording' => $submission->part2_recording,
            'file'      => $submission->file_submission,
            default     => null,
        };

        return $this->serveProtectedInlineFile($path, $assignment->title . '-' . $type);
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $user = Auth::user();
        $this->authorizeStudentAssignment($user, $assignment);

        $state = LessonProgression::stateForAssignment($user, $assignment);

        if (! $state['is_unlocked']) {
            return redirect()->route('student.materi.index')
                ->with('error', $state['lock_reason'] ?? 'Tugas ini masih terkunci.');
        }

        $assignment->load('questions');
        $hasPart1 = $assignment->questions->isNotEmpty();
        $part = $request->input('part');
        $existing = Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $isLate = $assignment->due_date && now()->isAfter($assignment->due_date);

        // ─── PART 1: Pilihan Ganda dengan Standar Kelulusan ────────────────
        if ($part === 'part1') {
            if (! $hasPart1) {
                return back()->with('error', 'Tugas ini tidak memiliki soal pilihan ganda Part 1.');
            }

            $request->validate([
                'answers'   => 'required|array',
                'answers.*' => 'required|in:A,B,C,D',
            ]);

            $submittedAnswers = $request->input('answers', []);
            $totalCount = $assignment->questions->count();
            $correctCount = 0;

            foreach ($assignment->questions as $question) {
                $chosen = strtoupper((string) ($submittedAnswers[$question->id] ?? ''));
                if ($chosen !== '' && $chosen === strtoupper((string) $question->correct_option)) {
                    $correctCount++;
                }
            }

            $maxScore = (float) ($assignment->max_score ?: 100);
            $part1Score = round(($correctCount / max(1, $totalCount)) * $maxScore, 2);
            $requiredScore = (float) $state['part1_required_score'];
            $passed = $part1Score >= $requiredScore;

            Submission::updateOrCreate(
                [
                    'assignment_id' => $assignment->id,
                    'student_id'    => $user->id,
                ],
                [
                    'part1_answers'       => $submittedAnswers,
                    'part1_score'         => $part1Score,
                    'part1_correct_count' => $correctCount,
                    'part1_total_count'   => $totalCount,
                    'part1_passed'        => $passed,
                    'part1_submitted_at'  => now(),
                    'submitted_at'        => $existing?->submitted_at ?? now(),
                    'is_late'             => $existing?->is_late ?? $isLate,
                    'status'              => ($existing && $existing->status === 'graded') ? 'graded' : 'submitted',
                ]
            );

            $scoreStr = LessonProgression::formatScore($part1Score);
            $reqStr = LessonProgression::formatScore($requiredScore);
            $targetRoute = ($request->boolean('from_lesson') && $assignment->lesson_id)
                ? redirect()->route('student.materi.show', $assignment->lesson_id)
                : redirect()->route('student.tugas.show', $assignment);

            if ($passed) {
                return $targetRoute->with(
                    'success',
                    "Part 1 Lulus! Nilai Anda {$scoreStr} ({$correctCount}/{$totalCount} benar, min. {$reqStr}). Part 2 (Upload Foto & Rekaman) sekarang terbuka!"
                );
            }

            return $targetRoute->with(
                'error',
                "Part 1 Belum Lulus: Nilai Anda {$scoreStr} ({$correctCount}/{$totalCount} benar). Minimal nilai {$reqStr} diperlukan untuk membuka Part 2. Silakan coba lagi."
            );
        }

        // ─── PART 2 (Upload Foto & Rekaman) / Pengumpulan Tugas ───────────
        if ($hasPart1 && ! ($state['part1_passed'] ?? false)) {
            $reqStr = LessonProgression::formatScore($state['part1_required_score']);
            return back()->with(
                'error',
                "Part 2 masih terkunci! Anda harus menyelesaikan Part 1 Pilihan Ganda dengan nilai minimal {$reqStr} terlebih dahulu."
            );
        }

        $request->validate([
            'part2_photo'     => 'nullable|image|max:10240', // JPG/PNG/WEBP max 10MB
            'part2_recording' => 'nullable|file|mimes:mp3,wav,m4a,ogg,oga,webm,mp4,mov,aac|max:30720', // 30MB
            'part2_notes'     => 'nullable|string',
            'answer_text'     => 'nullable|string',
            'file_submission' => 'nullable|file|max:10240',
        ]);

        $photoPath = $existing?->part2_photo;
        if ($request->hasFile('part2_photo')) {
            $photoPath = $request->file('part2_photo')->store('submissions/photos', 'public');
        }

        $recordingPath = $existing?->part2_recording;
        if ($request->hasFile('part2_recording')) {
            $recordingPath = $request->file('part2_recording')->store('submissions/recordings', 'public');
        }

        $filePath = $existing?->file_submission;
        if ($request->hasFile('file_submission')) {
            $filePath = $request->file('file_submission')->store('submissions', 'public');
        }

        $notes = $request->input('part2_notes', $request->input('answer_text'));

        if ($part === 'part2' && ! $photoPath && ! $recordingPath && empty(trim((string) $notes))) {
            return back()->with('error', 'Unggah minimal satu bukti (foto, rekaman suara/video, atau catatan progres offline).');
        }

        Submission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id'    => $user->id,
            ],
            [
                'answer_text'        => $notes ?? $existing?->answer_text,
                'file_submission'    => $filePath,
                'part2_photo'        => $photoPath,
                'part2_recording'    => $recordingPath,
                'part2_notes'        => $notes ?? $existing?->part2_notes,
                'part2_submitted_at' => now(),
                'submitted_at'       => now(),
                'is_late'            => $isLate,
                'status'             => 'submitted',
            ]
        );

        if ($request->boolean('from_lesson') && $assignment->lesson_id) {
            return redirect()->route('student.materi.show', $assignment->lesson_id)
                ->with('success', 'Part 2 (Foto & Rekaman Progres) berhasil dikirim! Menunggu penilaian sensei.');
        }

        return redirect()->route('student.tugas.show', $assignment)
            ->with('success', 'Tugas Part 2 (Foto & Rekaman Progres Offline) berhasil dikumpulkan!');
    }

    private function authorizeStudentAssignment($user, Assignment $assignment): void
    {
        $hasAccess = $assignment->is_published
            && $user->classes()->where('classes.id', $assignment->class_id)->exists();

        if (! $hasAccess) {
            abort(403, 'Anda tidak memiliki akses ke tugas ini.');
        }
    }
}
