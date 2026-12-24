<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'subject_id',
        'class_id',
        'created_by',
        'title',
        'slug',
        'description',
        'content',
        'video_url',
        'meeting_link',
        'file_attachment',
        'audio_file',
        'type',
        'duration_minutes',
        'passing_grade',
        'sort_order',
        'is_published',
        'is_locked',
    ];

    protected $casts = [
        'passing_grade' => 'decimal:2',
        'is_published'  => 'boolean',
        'is_locked'     => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($lesson) {
            if (empty($lesson->slug)) {
                $lesson->slug = Str::slug($lesson->title) . '-' . Str::random(5);
            }
        });
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }

    public function classRoom()
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function classes()
    {
        return $this->belongsToMany(ClassRoom::class, 'class_lesson', 'lesson_id', 'class_id')
                    ->withTimestamps();
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    /**
     * Convert YouTube (watch, youtu.be, shorts, live, embed) or Vimeo URLs into an iframe-safe embed URL.
     */
    public function getEmbedVideoUrlAttribute(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }

        // YouTube formats: watch?v=ID, youtu.be/ID, shorts/ID, live/ID, embed/ID
        if (preg_match('~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1] . '?rel=0';
        }

        // Vimeo formats: vimeo.com/123456 or player.vimeo.com/video/123456
        if (preg_match('~(?:player\.)?vimeo\.com/(?:video/)?([0-9]+)~i', $url, $matches)) {
            return 'https://player.vimeo.com/video/' . $matches[1];
        }

        return null;
    }
}
