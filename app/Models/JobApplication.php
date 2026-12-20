<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobApplication extends Model
{
    public const RECEIVED = 'received';

    public const SHORTLISTED = 'shortlisted';

    public const NOT_SELECTED = 'not_selected';

    public const STATUSES = [self::RECEIVED, self::SHORTLISTED, self::NOT_SELECTED];

    protected $fillable = ['job_posting_id', 'user_id', 'status'];

    public function jobPosting(): BelongsTo
    {
        return $this->belongsTo(JobPosting::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
