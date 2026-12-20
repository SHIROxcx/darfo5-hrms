<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A job opening that HR posts and applicants can apply to. Position, division and unit are text, like the rest of the system. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table) {
            $table->id();
            $table->string('title');                                  // the position
            $table->string('division')->nullable();
            $table->string('unit')->nullable();
            $table->unsignedTinyInteger('salary_grade')->nullable();
            $table->unsignedSmallInteger('slots')->default(1);
            $table->text('description')->nullable();
            $table->text('qualifications')->nullable();
            $table->date('closes_on')->nullable();                    // empty = open until HR closes it
            $table->string('status', 10)->default('open');            // JobPosting::STATUSES
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'closes_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
