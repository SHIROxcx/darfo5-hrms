<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Email alerts for the chat: HR switches them on or off in `app_settings` (a small key/value table for switches HR
     * controls), and `chat_threads.employee_emailed_id` remembers the newest HR message the employee was already emailed
     * about, so one unread run gets one email.
     */
    public function up(): void
    {
        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('chat_threads', function (Blueprint $table) {
            $table->unsignedBigInteger('employee_emailed_id')->default(0)->after('hr_read_id');
        });
    }

    public function down(): void
    {
        Schema::table('chat_threads', function (Blueprint $table) {
            $table->dropColumn('employee_emailed_id');
        });

        Schema::dropIfExists('app_settings');
    }
};
