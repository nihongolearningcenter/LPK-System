<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kanji extends Model
{
    use HasFactory;

    protected $fillable = [
        'character',
        'jlpt_level',
        'onyomi',
        'kunyomi',
        'meaning',
        'strokes',
        'examples',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'examples'  => 'array',
        'strokes'   => 'integer',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
