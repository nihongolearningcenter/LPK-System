<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Manage\ResolvesPanelContext;
use App\Models\Vocabulary;
use App\Models\Subject;
use Illuminate\Http\Request;

class VocabularyController extends Controller
{
    use ResolvesPanelContext;

    private const CATEGORIES = ['Salam', 'Angka', 'Waktu', 'Warna', 'Makanan', 'Keluarga', 'Tempat', 'Pekerjaan', 'Sifat', 'Kata Kerja'];

    private function kotobaViewContext(): array
    {
        $ctx = $this->panelContext();
        $ctx['kotobaRouteBase'] = $ctx['isAdmin'] ? 'admin.kosakata' : 'instructor.kotoba';
        $ctx['categories'] = self::CATEGORIES;
        return $ctx;
    }

    public function index(Request $request)
    {
        $query = Vocabulary::with('subject')->latest();

        if ($request->filled('jlpt_level')) {
            $query->where('jlpt_level', $request->jlpt_level);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('japanese', 'like', '%' . $request->search . '%')
                  ->orWhere('hiragana', 'like', '%' . $request->search . '%')
                  ->orWhere('romaji', 'like', '%' . $request->search . '%')
                  ->orWhere('meaning_id', 'like', '%' . $request->search . '%');
            });
        }

        $vocabularies = $query->paginate(20)->withQueryString();

        return view('admin.kosakata.index', array_merge($this->kotobaViewContext(), compact('vocabularies')));
    }

    public function create()
    {
        $subjects = Subject::where('is_active', true)->get();

        return view('admin.kosakata.create', array_merge($this->kotobaViewContext(), compact('subjects')));
    }

    public function store(Request $request)
    {
        $ctx = $this->kotobaViewContext();
        $validated = $request->validate([
            'subject_id'          => 'nullable|exists:subjects,id',
            'japanese'            => 'required|string|max:255',
            'hiragana'            => 'nullable|string|max:255',
            'romaji'              => 'nullable|string|max:255',
            'meaning_id'          => 'required|string|max:255',
            'part_of_speech'      => 'nullable|string|max:100',
            'jlpt_level'          => 'nullable|in:N5,N4,N3,N2,N1,dasar',
            'category'            => 'nullable|string|max:100',
            'example_sentence_jp' => 'nullable|string',
            'example_sentence_id' => 'nullable|string',
        ]);

        $validated['is_active'] = true;

        Vocabulary::create($validated);

        return redirect()->route($ctx['kotobaRouteBase'] . '.index')->with('success', 'Kotoba 言葉 baru berhasil ditambahkan!');
    }

    public function edit(Vocabulary $kotoba)
    {
        $subjects = Subject::where('is_active', true)->get();

        return view('admin.kosakata.edit', array_merge($this->kotobaViewContext(), [
            'vocab'    => $kotoba,
            'subjects' => $subjects,
        ]));
    }

    public function update(Request $request, Vocabulary $kotoba)
    {
        $ctx = $this->kotobaViewContext();
        $validated = $request->validate([
            'subject_id'          => 'nullable|exists:subjects,id',
            'japanese'            => 'required|string|max:255',
            'hiragana'            => 'nullable|string|max:255',
            'romaji'              => 'nullable|string|max:255',
            'meaning_id'          => 'required|string|max:255',
            'part_of_speech'      => 'nullable|string|max:100',
            'jlpt_level'          => 'nullable|in:N5,N4,N3,N2,N1,dasar',
            'category'            => 'nullable|string|max:100',
            'example_sentence_jp' => 'nullable|string',
            'example_sentence_id' => 'nullable|string',
        ]);

        $kotoba->update($validated);

        return redirect()->route($ctx['kotobaRouteBase'] . '.index')->with('success', 'Kotoba 言葉 berhasil diperbarui!');
    }

    public function destroy(Vocabulary $kotoba)
    {
        $ctx = $this->kotobaViewContext();
        $kotoba->delete();
        return redirect()->route($ctx['kotobaRouteBase'] . '.index')->with('success', 'Kotoba 言葉 berhasil dihapus.');
    }
}
