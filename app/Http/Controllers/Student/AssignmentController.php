<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Submission;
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
        $state = LessonProgression::stateForAssignment($user, $assignment);

        if (! $state['is_unlocked']) {
            return redirect()->route('student.materi.index')
                ->with('error', $state['lock_reason'] ?? 'Tugas ini masih terkunci.');
        }

        $submission = $state['submission'] ?? Submission::where('assignment_id', $assignment->id)
            ->where('student_id', $user->id)
            ->first();

        $assignment->load(['classRoom', 'subject', 'lesson']);

        return view('student.tugas.show', [
            'assignment'    => $assignment,
            'submission'    => $submission,
            'requiredScore' => $state['required_score'],
            'isPassed'      => $state['is_passed'],
        ]);
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $user = Auth::user();
        $state = LessonProgression::stateForAssignment($user, $assignment);

        if (! $state['is_unlocked']) {
            return redirect()->route('student.materi.index')
                ->with('error', $state['lock_reason'] ?? 'Tugas ini masih terkunci.');
        }

        $request->validate([
            'answer_text'     => 'nullable|string',
            'file_submission' => 'nullable|file|max:10240', // Max 10MB
        ]);

        $filePath = null;
        if ($request->hasFile('file_submission')) {
            $filePath = $request->file('file_submission')->store('submissions', 'public');
        }

        $isLate = $assignment->due_date && now()->isAfter($assignment->due_date);

        Submission::updateOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id'    => $user->id,
            ],
            [
                'answer_text'     => $request->answer_text,
                'file_submission' => $filePath ?? optional(Submission::where('assignment_id', $assignment->id)->where('student_id', $user->id)->first())->file_submission,
                'submitted_at'    => now(),
                'is_late'         => $isLate,
                'status'          => 'submitted',
            ]
        );

        if ($request->boolean('from_lesson') && $assignment->lesson_id) {
            return redirect()->route('student.materi.show', $assignment->lesson_id)
                ->with('success', 'Tugas berhasil dikumpulkan! Menunggu penilaian pengajar untuk membuka materi selanjutnya.');
        }

        return redirect()->route('student.tugas.show', $assignment)->with('success', 'Tugas berhasil dikumpulkan!');
    }
}
