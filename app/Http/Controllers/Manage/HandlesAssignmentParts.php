<?php

namespace App\Http\Controllers\Manage;

use App\Models\Assignment;
use App\Models\AssignmentQuestion;
use Illuminate\Http\Request;

trait HandlesAssignmentParts
{
    /**
     * Rule array for optional inline Part 1 multiple-choice questions on create/update.
     */
    protected function partQuestionRules(): array
    {
        return [
            'part1_passing_grade'        => 'nullable|numeric|min:0|max:100',
            'is_locked'                  => 'nullable|boolean',
            'part2_instruction'          => 'nullable|string',
            'questions'                  => 'nullable|array',
            'questions.*.question_text'  => 'required_with:questions.*|string',
            'questions.*.option_a'       => 'required_with:questions.*|string|max:500',
            'questions.*.option_b'       => 'required_with:questions.*|string|max:500',
            'questions.*.option_c'       => 'required_with:questions.*|string|max:500',
            'questions.*.option_d'       => 'required_with:questions.*|string|max:500',
            'questions.*.correct_option' => 'required_with:questions.*|in:A,B,C,D',
        ];
    }

    /**
     * Persist new inline Part 1 multiple-choice questions attached to an assignment.
     */
    protected function appendPart1Questions(Assignment $assignment, array $questionsInput): void
    {
        $nextOrder = ((int) $assignment->questions()->max('sort_order')) + 1;

        foreach ($questionsInput as $row) {
            if (empty(trim((string) ($row['question_text'] ?? '')))) {
                continue;
            }

            $assignment->questions()->create([
                'question_text'  => trim((string) $row['question_text']),
                'option_a'       => trim((string) ($row['option_a'] ?? '')),
                'option_b'       => trim((string) ($row['option_b'] ?? '')),
                'option_c'       => trim((string) ($row['option_c'] ?? '')),
                'option_d'       => trim((string) ($row['option_d'] ?? '')),
                'correct_option' => strtoupper((string) ($row['correct_option'] ?? 'A')),
                'sort_order'     => $nextOrder++,
            ]);
        }
    }

    public function storeQuestion(Request $request, Assignment $tuga)
    {
        $validated = $request->validate([
            'question_text'  => 'required|string',
            'option_a'       => 'required|string|max:500',
            'option_b'       => 'required|string|max:500',
            'option_c'       => 'required|string|max:500',
            'option_d'       => 'required|string|max:500',
            'correct_option' => 'required|in:A,B,C,D',
        ]);

        $validated['sort_order'] = ((int) $tuga->questions()->max('sort_order')) + 1;
        $tuga->questions()->create($validated);

        return back()->with('success', 'Soal Pilihan Ganda (Part 1) berhasil ditambahkan.');
    }

    public function destroyQuestion(Assignment $tuga, AssignmentQuestion $question)
    {
        if ((int) $question->assignment_id !== (int) $tuga->id) {
            abort(404);
        }

        $question->delete();

        return back()->with('success', 'Soal Pilihan Ganda (Part 1) berhasil dihapus.');
    }
}
