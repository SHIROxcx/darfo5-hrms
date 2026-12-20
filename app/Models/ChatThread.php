<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** The one chat between HR (all staff share it) and one employee. See the create_chat_tables migration. */
class ChatThread extends Model
{
    protected $fillable = [
        'employee_id', 'last_message_at', 'last_preview', 'last_from_employee',
        'last_employee_message_id', 'last_hr_message_id', 'employee_read_id', 'hr_read_id', 'employee_emailed_id',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'last_from_employee' => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    /** HR has not read the employee's latest message. */
    public function hrHasUnread(): bool
    {
        return $this->last_employee_message_id > $this->hr_read_id;
    }

    /** The employee has not read HR's latest message. */
    public function employeeHasUnread(): bool
    {
        return $this->last_hr_message_id > $this->employee_read_id;
    }

    public function scopeUnreadForHr(Builder $query): Builder
    {
        return $query->whereColumn('last_employee_message_id', '>', 'hr_read_id');
    }

    public function scopeUnreadForEmployee(Builder $query): Builder
    {
        return $query->whereColumn('last_hr_message_id', '>', 'employee_read_id');
    }
}
