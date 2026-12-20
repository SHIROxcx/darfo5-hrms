<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** One applicant applying to one opening. Removing the opening or the account removes the row. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_posting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12)->default('received');       // JobApplication::STATUSES
            $table->timestamps();

            $table->unique(['job_posting_id', 'user_id']);            // one application per person per opening
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_applications');
    }
};
