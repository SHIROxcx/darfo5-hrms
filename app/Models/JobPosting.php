<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosting extends Model
{
    public const OPEN = 'open';

    public const CLOSED = 'closed';

    public const STATUSES = [self::OPEN, self::CLOSED];

    protected $fillable = ['title', 'division', 'unit', 'salary_grade', 'slots', 'description', 'duties', 'qualifications', 'closes_on', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['closes_on' => 'date'];
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Open by HR and not past its closing date (the closing day itself still counts, in Manila time: the app clock is UTC). */
    public function scopeAcceptingApplications(Builder $query): Builder
    {
        return $query->where('status', self::OPEN)
            ->where(fn (Builder $q) => $q->whereNull('closes_on')->orWhereDate('closes_on', '>=', now('Asia/Manila')->toDateString()));
    }

    public function isAcceptingApplications(): bool
    {
        return $this->status === self::OPEN && ($this->closes_on === null || $this->closes_on->toDateString() >= now('Asia/Manila')->toDateString());
    }
}
