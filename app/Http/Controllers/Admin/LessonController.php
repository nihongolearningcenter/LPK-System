<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use App\Models\Subject;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LessonController extends Controller
{
    public function index(Request $request)
    {
        $with = ['subject', 'classRoom', 'author'];
        if (Schema::hasTable('class_lesson')) {
            $with[] = 'classes';
        }
        $query = Lesson::with($with)->latest();

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }

        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        $lessons = $query->paginate(12)->withQueryString();
        $subjects = Subject::where('is_active', true)->get();
        $uploaders = User::whereIn('id', Lesson::whereNotNull('created_by')->select('created_by'))
            ->orderBy('name')
            ->get();

        return view('admin.materi.index', compact('lessons', 'subjects', 'uploaders'));
    }

    public function create()
    {
        $subjects = Subject::where('is_active', true)->get();
        $classes = ClassRoom::with('program')->where('status', 'active')->get();

        return view('admin.materi.create', compact('subjects', 'classes'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'subject_id'       => 'required|exists:subjects,id',
            'class_id'         => 'nullable|exists:classes,id',
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'content'          => 'nullable|string',
            'video_url'        => 'nullable|url',
            'meeting_link'     => 'nullable|url|max:500',
            'file_attachment'  => 'nullable|file|max:20480', // Max 20MB
            'type'             => 'required|in:text,video,audio,mixed',
            'duration_minutes' => 'nullable|integer|min:1',
            'sort_order'       => 'nullable|integer',
            'passing_grade'    => 'nullable|numeric|min:0|max:100',
            'is_locked'        => 'nullable|boolean',
            'is_published'     => 'nullable|boolean',
        ]);

        if ($request->hasFile('file_attachment')) {
            $validated['file_attachment'] = $request->file('file_attachment')->store('lessons', 'public');
        }

        $validated['created_by']    = auth()->id();
        $validated['is_published']  = $request->has('is_published');
        $validated['is_locked']     = $request->boolean('is_locked');
        $validated['passing_grade'] = $request->filled('passing_grade') ? (int) $validated['passing_grade'] : null;
        $validated['slug']          = Str::slug($validated['title']) . '-' . Str::random(5);

        Lesson::create($validated);

        return redirect()->route('admin.materi.index')->with('success', 'Materi pelajaran berhasil ditambahkan!');
    }

    public function edit(Lesson $materi)
    {
        $subjects = Subject::where('is_active', true)->get();
        $classes = ClassRoom::with('program')->where('status', 'active')->get();

        return view('admin.materi.edit', [
            'lesson'   => $materi,
            'subjects' => $subjects,
            'classes'  => $classes,
        ]);
    }

    public function downloadAttachment(Request $request, Lesson $materi)
    {
        return $this->servePublicStorageFile(
            $materi->file_attachment,
            $materi->title,
            $request->boolean('download')
        );
    }

    public function update(Request $request, Lesson $materi)
    {
        $validated = $request->validate([
            'subject_id'       => 'required|exists:subjects,id',
            'class_id'         => 'nullable|exists:classes,id',
            'title'            => 'required|string|max:255',
            'description'      => 'nullable|string',
            'content'          => 'nullable|string',
            'video_url'        => 'nullable|url',
            'meeting_link'     => 'nullable|url|max:500',
            'file_attachment'  => 'nullable|file|max:20480',
            'type'             => 'required|in:text,video,audio,mixed',
            'duration_minutes' => 'nullable|integer|min:1',
            'sort_order'       => 'nullable|integer',
            'passing_grade'    => 'nullable|numeric|min:0|max:100',
            'is_locked'        => 'nullable|boolean',
            'is_published'     => 'nullable|boolean',
        ]);

        if ($request->hasFile('file_attachment')) {
            $validated['file_attachment'] = $request->file('file_attachment')->store('lessons', 'public');
        }

        $validated['is_published']  = $request->has('is_published');
        $validated['is_locked']     = $request->boolean('is_locked');
        $validated['passing_grade'] = $request->filled('passing_grade') ? (int) $validated['passing_grade'] : null;
        $materi->update($validated);

        return redirect()->route('admin.materi.index')->with('success', 'Materi pelajaran berhasil diperbarui!');
    }

    public function destroy(Lesson $materi)
    {
        $materi->delete();
        return redirect()->route('admin.materi.index')->with('success', 'Materi berhasil dihapus.');
    }
}
