<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Kana;
use Illuminate\Http\Request;

class KanaController extends Controller
{
    use ResolvesPanelContext;

    private const ROW_GROUPS = [
        'Vokal',
        'Ka-gyō',
        'Sa-gyō',
        'Ta-gyō',
        'Na-gyō',
        'Ha-gyō',
        'Ma-gyō',
        'Ya-gyō',
        'Ra-gyō',
        'Wa-gyō & N',
        'Dakuon / Lainnya',
    ];

    public function index(Request $request)
    {
        $ctx = $this->panelContext();
        $query = Kana::query()->orderBy('script')->orderBy('sort_order')->orderBy('id');

        if ($request->filled('script')) {
            $query->where('script', $request->script);
        }

        if ($request->filled('row_group')) {
            $query->where('row_group', $request->row_group);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('character', 'like', "%{$search}%")
                  ->orWhere('romaji', 'like', "%{$search}%")
                  ->orWhere('example_word', 'like', "%{$search}%");
            });
        }

        $kanas = $query->paginate(30)->withQueryString();
        $rowGroups = self::ROW_GROUPS;

        return view('manage.kana.index', array_merge($ctx, compact('kanas', 'rowGroups')));
    }

    public function create()
    {
        $ctx = $this->panelContext();
        $rowGroups = self::ROW_GROUPS;

        return view('manage.kana.create', array_merge($ctx, compact('rowGroups')));
    }

    public function store(Request $request)
    {
        $ctx = $this->panelContext();
        $data = $this->validateKana($request);

        Kana::create($data);

        return redirect()->route($ctx['routePrefix'] . '.kana.index')
            ->with('success', 'Karakter Hiragana / Katakana berhasil ditambahkan!');
    }

    public function edit(Kana $kana)
    {
        $ctx = $this->panelContext();
        $rowGroups = self::ROW_GROUPS;

        return view('manage.kana.edit', array_merge($ctx, compact('kana', 'rowGroups')));
    }

    public function update(Request $request, Kana $kana)
    {
        $ctx = $this->panelContext();
        $data = $this->validateKana($request);

        $kana->update($data);

        return redirect()->route($ctx['routePrefix'] . '.kana.index')
            ->with('success', 'Karakter Hiragana / Katakana berhasil diperbarui!');
    }

    public function destroy(Kana $kana)
    {
        $ctx = $this->panelContext();
        $kana->delete();

        return redirect()->route($ctx['routePrefix'] . '.kana.index')
            ->with('success', 'Karakter Hiragana / Katakana berhasil dihapus.');
    }

    private function validateKana(Request $request): array
    {
        $validated = $request->validate([
            'script'       => 'required|in:hiragana,katakana',
            'row_group'    => 'required|string|max:50',
            'character'    => 'required|string|max:16',
            'romaji'       => 'required|string|max:32',
            'example_word' => 'nullable|string|max:255',
            'sort_order'   => 'nullable|integer|min:0',
            'is_active'    => 'nullable|boolean',
        ]);

        return [
            'script'       => $validated['script'],
            'row_group'    => trim($validated['row_group']),
            'character'    => trim($validated['character']),
            'romaji'       => trim($validated['romaji']),
            'example_word' => $validated['example_word'] ?? null,
            'sort_order'   => (int) ($validated['sort_order'] ?? 0),
            'is_active'    => $request->boolean('is_active', true),
        ];
    }
}
