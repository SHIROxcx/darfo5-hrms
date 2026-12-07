<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * These tables hold one row per employee and are read with first(). From here on the database refuses a second row, so
 * two saves at the same moment cannot make one.
 */
return new class extends Migration
{
    private const TABLES = [
        'employee_profiles', 'pds_personal_info', 'pds_family_background', 'pds_other_info', 'pds_questions', 'pds_government_id',
    ];

    public function up(): void
    {
        // Every table is checked before any is changed. Nothing is deleted here: a person decides which row is right.
        $duplicates = [];

        foreach (self::TABLES as $table) {
            $userIds = DB::table($table)->groupBy('user_id')->havingRaw('count(*) > 1')->pluck('user_id');

            if ($userIds->isNotEmpty()) {
                $duplicates[] = "{$table} (user_id {$userIds->implode(', ')})";
            }
        }

        if ($duplicates !== []) {
            throw new RuntimeException('Some employees have more than one row. Remove the extra rows, then migrate again: '.implode('; ', $duplicates));
        }

        foreach (self::TABLES as $table) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->unique('user_id'));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                // MySQL needs an index behind the foreign key before the unique one can go.
                $blueprint->index('user_id');
                $blueprint->dropUnique(['user_id']);
            });
        }
    }
};
