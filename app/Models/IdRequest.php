<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An employee's request for a printed ID. pending (HR to check and print) → ready (waiting to be picked up) → claimed.
 * HR can send a pending or ready one back as returned, with a note; the employee fixes the details and sends it again.
 */
class IdRequest extends Model
{
    public const PENDING = 'pending';

    public const RETURNED = 'returned';

    public const READY = 'ready';

    public const CLAIMED = 'claimed';

    public const STATUSES = [self::PENDING, self::RETURNED, self::READY, self::CLAIMED];

    /** The steps HR may take from each status. */
    public const NEXT_STEPS = [
        self::PENDING => [self::READY, self::RETURNED],
        self::READY => [self::CLAIMED, self::RETURNED],
    ];

    /** Why the person needs an ID. Mirrored by hand in resources/js/types/id-request.ts. */
    public const REASONS = ['new', 'lost', 'damaged', 'change', 'other'];

    protected $fillable = ['user_id', 'status', 'reason', 'employee_note', 'hr_note', 'handled_by', 'handled_at', 'requested_at'];

    protected $attributes = ['status' => self::PENDING];

    protected static function booted(): void
    {
        static::creating(function (IdRequest $idRequest) {
            $idRequest->requested_at ??= now();
        });
    }

    protected function casts(): array
    {
        return [
            'handled_at' => 'datetime',
            'requested_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** One line of a person's record, read the same way by My ID and the HR history dialog. */
    public function historyRow(): array
    {
        return [
            'status' => $this->status,
            'reason' => $this->reason,
            'employee_note' => $this->employee_note,
            'hr_note' => $this->hr_note,
            'requested_at' => $this->requested_at?->toDateString(),
            'handled_at' => $this->handled_at?->toDateString(),
        ];
    }
}
