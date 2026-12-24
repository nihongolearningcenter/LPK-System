<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = [
        'assignment_id',
        'student_id',
        'answer_text',
        'file_submission',
        'part1_answers',
        'part1_score',
        'part1_correct_count',
        'part1_total_count',
        'part1_passed',
        'part1_submitted_at',
        'part2_photo',
        'part2_recording',
        'part2_notes',
        'part2_submitted_at',
        'submitted_at',
        'is_late',
        'score',
        'feedback',
        'graded_by',
        'graded_at',
        'status',
    ];

    protected $casts = [
        'submitted_at'       => 'datetime',
        'graded_at'          => 'datetime',
        'part1_submitted_at' => 'datetime',
        'part2_submitted_at' => 'datetime',
        'is_late'            => 'boolean',
        'part1_passed'       => 'boolean',
        'part1_answers'      => 'array',
        'part1_score'        => 'decimal:2',
        'score'              => 'decimal:2',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function grader()
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
