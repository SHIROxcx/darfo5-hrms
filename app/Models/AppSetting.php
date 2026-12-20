<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A switch or value HR controls from a screen (not from `.env`). One row per key. */
class AppSetting extends Model
{
    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    public static function flag(string $key, bool $default = false): bool
    {
        $value = static::whereKey($key)->value('value');

        return $value === null ? $default : $value === '1';
    }

    public static function setFlag(string $key, bool $on): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $on ? '1' : '0']);
    }
}
