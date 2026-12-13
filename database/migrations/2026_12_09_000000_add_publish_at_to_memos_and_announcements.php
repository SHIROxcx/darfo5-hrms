<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When HR wants a memo or announcement to go out. Empty means it is not waiting for a time. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['memos', 'announcements'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->timestamp('publish_at')->nullable());
        }
    }

    public function down(): void
    {
        foreach (['memos', 'announcements'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('publish_at'));
        }
    }
};
