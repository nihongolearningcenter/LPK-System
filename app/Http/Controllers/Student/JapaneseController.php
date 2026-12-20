<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Kana;
use App\Models\Kanji;
use Illuminate\Http\Request;

class JapaneseController extends Controller
{
    public function hiraganaKatakana(Request $request)
    {
        $allKanas = Kana::active()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $hiraganaGroups = $allKanas->where('script', 'hiragana')->groupBy('row_group');
        $katakanaGroups = $allKanas->where('script', 'katakana')->groupBy('row_group');

        $flashcards = $allKanas->map(function (Kana $k) {
            return [
                'char'    => $k->character,
                'romaji'  => $k->romaji,
                'script'  => $k->script,
                'group'   => $k->row_group,
                'example' => $k->example_word ?? '',
            ];
        })->values()->all();

        $initialTab = $request->get('mode') === 'flashcard'
            ? 'flashcard'
            : ($request->get('script') === 'katakana' ? 'katakana' : 'hiragana');

        $initialScriptFilter = in_array($request->get('script'), ['hiragana', 'katakana'], true)
            ? $request->get('script')
            : 'all';

        return view('student.hiragana-katakana', compact(
            'hiraganaGroups',
            'katakanaGroups',
            'flashcards',
            'initialTab',
            'initialScriptFilter'
        ));
    }

    public function hiraganaKatakanaFlashcard(Request $request)
    {
        $request->merge(['mode' => 'flashcard']);
        return $this->hiraganaKatakana($request);
    }

    public function kanji(Request $request)
    {
        $level = $request->get('level', 'N5');
        $mode = $request->get('mode') === 'flashcard' ? 'flashcard' : 'list';

        $dbLevels = Kanji::active()
            ->select('jlpt_level')
            ->distinct()
            ->pluck('jlpt_level')
            ->all();

        $availableLevels = array_values(array_unique(array_merge(['N5', 'N4'], $dbLevels)));

        $kanjis = Kanji::active()
            ->where('jlpt_level', $level)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(function (Kanji $k) {
                return [
                    'id'       => $k->id,
                    'kanji'    => $k->character,
                    'level'    => $k->jlpt_level,
                    'onyomi'   => $k->onyomi ?: '-',
                    'kunyomi'  => $k->kunyomi ?: '-',
                    'meaning'  => $k->meaning,
                    'strokes'  => $k->strokes,
                    'examples' => $k->examples ?? [],
                ];
            })
            ->values()
            ->all();

        return view('student.kanji', compact('kanjis', 'level', 'availableLevels', 'mode'));
    }

    public function kanjiFlashcard(Request $request)
    {
        $request->merge(['mode' => 'flashcard']);
        return $this->kanji($request);
    }
}
