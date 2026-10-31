<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Interview extends Model
{
    protected $fillable = [
        'film_id',
        'person_id',
        'user_id',
        'title',
        'slug',
        'interviewee_name',
        'interviewee_role',
        'excerpt',
        'content',
        'video_url',
        'status',
        'approved_by',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    public function film(): BelongsTo
    {
        return $this->belongsTo(Film::class);
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Parse interview content into structured editorial Q&A blocks.
     *
     * @return array<int, array{type: string, speaker: ?string, text: string}>
     */
    public function formattedBlocks(): array
    {
        $paragraphs = preg_split('/\R{2,}/', trim((string) $this->content)) ?: [];
        $blocks = [];

        foreach ($paragraphs as $para) {
            $clean = trim($para);
            if ($clean === '') {
                continue;
            }

            if (preg_match('/^(?:Soru|Question|Q)\s*:\s*(.+)$/is', $clean, $m)) {
                $blocks[] = [
                    'type' => 'question',
                    'speaker' => $this->author?->name ?? 'Sinema Editörü',
                    'text' => trim($m[1]),
                ];
            } elseif (preg_match('/^([^:\n]{2,50})\s*:\s*(.+)$/s', $clean, $m)) {
                $blocks[] = [
                    'type' => 'answer',
                    'speaker' => trim($m[1]),
                    'text' => trim($m[2]),
                ];
            } else {
                $blocks[] = [
                    'type' => 'paragraph',
                    'speaker' => null,
                    'text' => $clean,
                ];
            }
        }

        return $blocks;
    }
}
