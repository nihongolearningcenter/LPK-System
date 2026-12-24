<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manage\HandlesAssignmentParts;
use App\Models\Assignment;
use App\Models\ClassRoom;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\Submission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AssignmentController extends Controller
{
    use HandlesAssignmentParts;

    public function index(Request $request)
    {
        $user = Auth::user();
        $classIds = ClassRoom::where('instructor_id', $user->id)->pluck('id');

        $query = Assignment::with(['classRoom', 'subject', 'lesson'])
            ->withCount(['submissions', 'questions'])
            ->where(function ($q) use ($user, $classIds) {
                $q->where('created_by', $user->id)
                  ->orWhereIn('class_id', $classIds);
            })
            ->latest();

        if ($request->filled('class_id')) {
            $query->where('class_id', $request->class_id);
        }

        $assignments = $query->paginate(12)->withQueryString();
        $classes = ClassRoom::where('instructor_id', $user->id)->get();

        return view('instructor.tugas.index', compact('assignments', 'classes'));
    }

    public function create()
    {
        $user = Auth::user();
        $classes  = ClassRoom::where('instructor_id', $user->id)->get();
        $subjects = Subject::where('is_active', true)->get();
        $classIds = $classes->pluck('id');
        $lessons  = Lesson::with('subject')
            ->where(function ($q) use ($user, $classIds) {
                $q->where('created_by', $user->id)
                  ->orWhereIn('class_id', $classIds)
                  ->orWhereNull('class_id');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('instructor.tugas.create', compact('classes', 'subjects', 'lessons'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'class_id'              => 'required|exists:classes,id',
            'subject_id'            => 'nullable|exists:subjects,id',
            'lesson_id'             => 'nullable|exists:lessons,id',
            'title'                 => 'required|string|max:255',
            'description'           => 'nullable|string',
            'file_attachment'       => 'nullable|file|max:10240',
            'due_date'              => 'nullable|date',
            'max_score'             => 'required|numeric|min:1|max:100',
            'passing_grade'         => 'nullable|numeric|min:0|max:100',
            'allow_late_submission' => 'boolean',
            'is_published'          => 'boolean',
        ], $this->partQuestionRules()));

        $filePath = null;
        if ($request->hasFile('file_attachment')) {
            $filePath = $request->file('file_attachment')->store('assignments', 'public');
        }

        $assignment = Assignment::create([
            'class_id'              => $validated['class_id'],
            'subject_id'            => $validated['subject_id'] ?? null,
            'lesson_id'             => $validated['lesson_id'] ?? null,
            'created_by'            => Auth::id(),
            'title'                 => $validated['title'],
            'description'           => $validated['description'] ?? null,
            'part2_instruction'     => $validated['part2_instruction'] ?? null,
            'file_attachment'       => $filePath,
            'due_date'              => $validated['due_date'] ?? null,
            'max_score'             => $validated['max_score'],
            'passing_grade'         => $request->filled('passing_grade') ? (int) $validated['passing_grade'] : null,
            'part1_passing_grade'   => $request->filled('part1_passing_grade') ? (int) $validated['part1_passing_grade'] : ($request->filled('passing_grade') ? (int) $validated['passing_grade'] : null),
            'is_locked'             => $request->boolean('is_locked'),
            'allow_late_submission' => $request->boolean('allow_late_submission'),
            'is_published'          => $request->boolean('is_published'),
        ]);

        if (!empty($validated['questions'])) {
            $this->appendPart1Questions($assignment, $validated['questions']);
        }

        return redirect()->route('instructor.tugas.index')
                         ->with('success', 'Tugas berhasil dibuat.');
    }

    public function show(Assignment $tuga)
    {
        return $this->submissions($tuga);
    }

    public function submissions(Assignment $tuga)
    {
        $tuga->load(['classRoom.students', 'subject', 'questions', 'submissions.student']);
        $submissions = $tuga->submissions->keyBy('student_id');
        $students = $tuga->classRoom?->students ?? collect();

        return view('instructor.tugas.submissions', [
            'assignment'  => $tuga,
            'submissions' => $submissions,
            'students'    => $students,
        ]);
    }

    public function grade(Request $request, Assignment $tuga, Submission $submission)
    {
        $validated = $request->validate([
            'score'    => 'required|numeric|min:0|max:' . $tuga->max_score,
            'feedback' => 'nullable|string',
        ]);

        $submission->update([
            'score'     => $validated['score'],
            'feedback'  => $validated['feedback'],
            'graded_by' => Auth::id(),
            'graded_at' => now(),
            'status'    => 'graded',
        ]);

        return back()->with('success', 'Nilai tugas siswa berhasil disimpan.');
    }

    public function edit(Assignment $tuga)
    {
        $tuga->load('questions');
        $user = Auth::user();
        $classes  = ClassRoom::where('instructor_id', $user->id)->get();
        $subjects = Subject::where('is_active', true)->get();
        $classIds = $classes->pluck('id');
        $lessons  = Lesson::with('subject')
            ->where(function ($q) use ($user, $classIds) {
                $q->where('created_by', $user->id)
                  ->orWhereIn('class_id', $classIds)
                  ->orWhereNull('class_id');
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('instructor.tugas.edit', [
            'assignment' => $tuga,
            'classes'    => $classes,
            'subjects'   => $subjects,
            'lessons'    => $lessons,
        ]);
    }

    public function update(Request $request, Assignment $tuga)
    {
        $validated = $request->validate(array_merge([
            'class_id'              => 'required|exists:classes,id',
            'subject_id'            => 'nullable|exists:subjects,id',
            'lesson_id'             => 'nullable|exists:lessons,id',
            'title'                 => 'required|string|max:255',
            'description'           => 'nullable|string',
            'file_attachment'       => 'nullable|file|max:10240',
            'due_date'              => 'nullable|date',
            'max_score'             => 'required|numeric|min:1|max:100',
            'passing_grade'         => 'nullable|numeric|min:0|max:100',
            'allow_late_submission' => 'boolean',
            'is_published'          => 'boolean',
        ], $this->partQuestionRules()));

        $filePath = $tuga->file_attachment;
        if ($request->hasFile('file_attachment')) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            $filePath = $request->file('file_attachment')->store('assignments', 'public');
        }

        $tuga->update([
            'class_id'              => $validated['class_id'],
            'subject_id'            => $validated['subject_id'] ?? null,
            'lesson_id'             => $validated['lesson_id'] ?? null,
            'title'                 => $validated['title'],
            'description'           => $validated['description'] ?? null,
            'part2_instruction'     => $validated['part2_instruction'] ?? null,
            'file_attachment'       => $filePath,
            'due_date'              => $validated['due_date'] ?? null,
            'max_score'             => $validated['max_score'],
            'passing_grade'         => $request->filled('passing_grade') ? (int) $validated['passing_grade'] : null,
            'part1_passing_grade'   => $request->filled('part1_passing_grade') ? (int) $validated['part1_passing_grade'] : ($request->filled('passing_grade') ? (int) $validated['passing_grade'] : null),
            'is_locked'             => $request->boolean('is_locked'),
            'allow_late_submission' => $request->boolean('allow_late_submission'),
            'is_published'          => $request->boolean('is_published'),
        ]);

        if (!empty($validated['questions'])) {
            $this->appendPart1Questions($tuga, $validated['questions']);
        }

        return redirect()->route('instructor.tugas.index')
                         ->with('success', 'Tugas berhasil diperbarui.');
    }

    public function destroy(Assignment $tuga)
    {
        if ($tuga->file_attachment && Storage::disk('public')->exists($tuga->file_attachment)) {
            Storage::disk('public')->delete($tuga->file_attachment);
        }
        $tuga->delete();

        return redirect()->route('instructor.tugas.index')
                         ->with('success', 'Tugas berhasil dihapus.');
    }
}
