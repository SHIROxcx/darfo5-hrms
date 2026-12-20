<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    public const TYPE_NEW = 'new';

    public const TYPE_PAST_EMPLOYEE = 'past_employee';

    public const TYPES = [self::TYPE_NEW, self::TYPE_PAST_EMPLOYEE];

    /** Past employees: stay in the present position, want a different one, or open to both. */
    public const STAY = ['stay', 'change', 'open'];

    protected $fillable = [
        'user_id', 'applicant_type',
        'employment_status', 'present_division', 'present_unit', 'present_position',
        'monthly_rate', 'first_hired_on', 'stay_preference',
    ];

    protected $casts = ['first_hired_on' => 'date', 'monthly_rate' => 'decimal:2'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
