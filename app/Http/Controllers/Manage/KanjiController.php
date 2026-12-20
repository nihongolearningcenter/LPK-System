<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kanji;
use Illuminate\Http\Request;

class KanjiController extends Controller
{
    use ResolvesPanelContext;

    public function index(Request $request)
    {
        $ctx = $this->panelContext();
        $query = Kanji::query()->orderBy('jlpt_level')->orderBy('sort_order')->orderBy('id');

        if ($request->filled('jlpt_level')) {
            $query->where('jlpt_level', $request->jlpt_level);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('character', 'like', "%{$search}%")
                  ->orWhere('meaning', 'like', "%{$search}%")
                  ->orWhere('onyomi', 'like', "%{$search}%")
                  ->orWhere('kunyomi', 'like', "%{$search}%");
            });
        }

        $kanjis = $query->paginate(24)->withQueryString();
        $levels = ['N5', 'N4', 'N3', 'N2', 'N1'];

        return view('manage.kanji.index', array_merge($ctx, compact('kanjis', 'levels')));
    }

    public function create()
    {
        $ctx = $this->panelContext();
        $levels = ['N5', 'N4', 'N3', 'N2', 'N1'];

        return view('manage.kanji.create', array_merge($ctx, compact('levels')));
    }

    public function store(Request $request)
    {
        $ctx = $this->panelContext();
        $data = $this->validateKanji($request);

        Kanji::create($data);

        return redirect()->route($ctx['routePrefix'] . '.kanji.index')
            ->with('success', 'Data Kanji (漢字) berhasil ditambahkan!');
    }

    public function edit(Kanji $kanji)
    {
        $ctx = $this->panelContext();
        $levels = ['N5', 'N4', 'N3', 'N2', 'N1'];

        return view('manage.kanji.edit', array_merge($ctx, compact('kanji', 'levels')));
    }

    public function update(Request $request, Kanji $kanji)
    {
        $ctx = $this->panelContext();
        $data = $this->validateKanji($request);

        $kanji->update($data);

        return redirect()->route($ctx['routePrefix'] . '.kanji.index')
            ->with('success', 'Data Kanji (漢字) berhasil diperbarui!');
    }

    public function destroy(Kanji $kanji)
    {
        $ctx = $this->panelContext();
        $kanji->delete();

        return redirect()->route($ctx['routePrefix'] . '.kanji.index')
            ->with('success', 'Data Kanji (漢字) berhasil dihapus.');
    }

    private function validateKanji(Request $request): array
    {
        $validated = $request->validate([
            'character'     => 'required|string|max:16',
            'jlpt_level'    => 'required|in:N5,N4,N3,N2,N1',
            'onyomi'        => 'nullable|string|max:255',
            'kunyomi'       => 'nullable|string|max:255',
            'meaning'       => 'required|string|max:255',
            'strokes'       => 'required|integer|min:1|max:40',
            'examples_text' => 'nullable|string|max:2000',
            'sort_order'    => 'nullable|integer|min:0',
            'is_active'     => 'nullable|boolean',
        ]);

        $lines = preg_split('/\r\n|\r|\n/', (string) ($validated['examples_text'] ?? ''));
        $examples = array_values(array_filter(array_map('trim', $lines ?: [])));

        return [
            'character'  => trim($validated['character']),
            'jlpt_level' => $validated['jlpt_level'],
            'onyomi'     => $validated['onyomi'] ?? '-',
            'kunyomi'    => $validated['kunyomi'] ?? '-',
            'meaning'    => $validated['meaning'],
            'strokes'    => (int) $validated['strokes'],
            'examples'   => $examples,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
            'is_active'  => $request->boolean('is_active', true),
        ];
    }
}
