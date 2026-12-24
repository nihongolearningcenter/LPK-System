<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_id',
        'subject_id',
        'lesson_id',
        'created_by',
        'title',
        'description',
        'part2_instruction',
        'file_attachment',
        'due_date',
        'max_score',
        'passing_grade',
        'part1_passing_grade',
        'is_locked',
        'allow_late_submission',
        'is_published',
    ];

    protected $casts = [
        'due_date'              => 'datetime',
        'max_score'             => 'decimal:2',
        'passing_grade'         => 'decimal:2',
        'part1_passing_grade'   => 'decimal:2',
        'is_locked'             => 'boolean',
        'allow_late_submission' => 'boolean',
        'is_published'          => 'boolean',
    ];

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions()
    {
        return $this->hasMany(AssignmentQuestion::class)->orderBy('sort_order')->orderBy('id');
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function effectivePassingGrade(): float
    {
        return (float) ($this->part1_passing_grade ?? $this->passing_grade ?? $this->lesson?->passing_grade ?? 70);
    }
}
