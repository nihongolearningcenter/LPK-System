<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $classIds = $user->classes()->pluck('classes.id');

        $lessons = Lesson::with(['subject', 'author'])
            ->where('is_published', true)
            ->where(function ($q) use ($classIds) {
                $q->whereIn('class_id', $classIds)
                  ->orWhereNull('class_id');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('student.materi.index', compact('lessons'));
    }

    public function show(Lesson $lesson)
    {
        $this->authorizeStudentLesson($lesson);
        $lesson->load(['subject', 'author']);
        return view('student.materi.show', compact('lesson'));
    }

    public function downloadAttachment(Request $request, Lesson $lesson)
    {
        $this->authorizeStudentLesson($lesson);
        return $this->servePublicStorageFile(
            $lesson->file_attachment,
            $lesson->title,
            $request->boolean('download')
        );
    }

    private function authorizeStudentLesson(Lesson $lesson): void
    {
        $user = Auth::user();
        $hasClassAccess = $lesson->class_id === null
            || $user->classes()->where('classes.id', $lesson->class_id)->exists();

        if (!$lesson->is_published || !$hasClassAccess) {
            abort(403, 'Anda tidak memiliki akses ke materi ini.');
        }
    }
}
