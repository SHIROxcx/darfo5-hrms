<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why the person needs the ID. Asked for when the request is sent, so HR can tell a first card from a replacement and
 * see what happened to the old one. Rows made before this column existed keep a null reason.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('id_requests', function (Blueprint $table) {
            $table->string('reason', 30)->nullable()->after('status');
            $table->string('employee_note', 200)->nullable()->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('id_requests', function (Blueprint $table) {
            $table->dropColumn(['reason', 'employee_note']);
        });
    }
};
