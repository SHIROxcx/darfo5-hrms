<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One shared chat thread between HR and each employee. "Unread" is kept as message ids, not times, so two things
     * that happen in the same second can never be mixed up: a side has unread messages when the other side's last
     * message id is higher than the id it has read up to.
     */
    public function up(): void
    {
        Schema::create('chat_threads', function (Blueprint $table) {
            $table->id();
            // The employee is the thread's owner; every HR staff member shares the other side. Deleting the account
            // deletes the chat with it (same as the rest of the person's records).
            $table->foreignId('employee_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->string('last_preview', 160)->nullable();
            $table->boolean('last_from_employee')->default(false);
            $table->unsignedBigInteger('last_employee_message_id')->default(0);
            $table->unsignedBigInteger('last_hr_message_id')->default(0);
            $table->unsignedBigInteger('employee_read_id')->default(0);
            $table->unsignedBigInteger('hr_read_id')->default(0);
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chat_thread_id')->constrained()->cascadeOnDelete();
            // Kept (as an anonymous "HR" message) when the staff member's account is deleted.
            $table->foreignId('sender_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['chat_thread_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_threads');
    }
};
