<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Support\DocumentDisplayHelper;
use App\Support\LessonProgression;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LessonController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $progression = LessonProgression::forStudent($user);

        return view('student.materi.index', [
            'lessons'      => $progression['lessons'],
            'lessonStates' => $progression['lessonStates'],
            'allTasks'     => $progression['allTasks'],
            'taskStates'   => $progression['taskStates'],
            'activeTab'    => request('tab', 'materi'),
        ]);
    }

    public function show(Lesson $lesson)
    {
        $this->authorizeStudentLesson($lesson);

        $user = Auth::user();
        $state = LessonProgression::stateForLesson($user, $lesson);

        if (! $state['is_unlocked']) {
            return redirect()->route('student.materi.index')
                ->with('error', $state['lock_reason'] ?? 'Materi ini masih terkunci.');
        }

        $lesson->load(['subject', 'author']);

        return view('student.materi.show', [
            'lesson'            => $lesson,
            'lessonState'       => $state,
            'attachmentDisplay' => DocumentDisplayHelper::describe($lesson->file_attachment),
        ]);
    }

    public function downloadAttachment(Request $request, Lesson $lesson)
    {
        $this->authorizeStudentLesson($lesson);

        $state = LessonProgression::stateForLesson(Auth::user(), $lesson);
        if (! $state['is_unlocked']) {
            abort(403, $state['lock_reason'] ?? 'Materi ini masih terkunci.');
        }

        // Materi siswa hanya ditampilkan inline (display-only) dan tidak dapat diunduh bebas
        return $this->serveProtectedInlineFile($lesson->file_attachment, $lesson->title);
    }

    private function authorizeStudentLesson(Lesson $lesson): void
    {
        $user = Auth::user();
        $studentClassIds = $user->classes()->pluck('classes.id');

        $hasClassAccess = $lesson->class_id === null
            || $studentClassIds->contains($lesson->class_id)
            || (Schema::hasTable('class_lesson') && $lesson->classes()->whereIn('classes.id', $studentClassIds)->exists());

        if (!$lesson->is_published || !$hasClassAccess) {
            abort(403, 'Anda tidak memiliki akses ke materi ini.');
        }
    }
}
