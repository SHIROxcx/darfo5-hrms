<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Announcement extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'body',
        'date',
        'tag',
        'attachments',
        'auto_delete',
        'delete_after',
        'publish_at',
        'created_by',
    ];

    protected $casts = [
        'attachments' => 'array',
        'auto_delete' => 'boolean',
        'delete_after' => 'date',
        'publish_at' => 'datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** What employees may see: everything that is not still waiting for its time. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->whereNull('publish_at');
    }

    public function isScheduled(): bool
    {
        return $this->publish_at !== null;
    }

    /**
     * Return the tag color classes used in both dashboards.
     */
    public static function tagColor(string $tag): string
    {
        return match ($tag) {
            'Reminder' => 'bg-yellow-100 text-yellow-700',
            'Policy' => 'bg-blue-100 text-blue-700',
            'Health' => 'bg-green-100 text-green-700',
            'Holiday' => 'bg-red-100 text-red-700',
            default => 'bg-gray-100 text-gray-600',
        };
    }
}
