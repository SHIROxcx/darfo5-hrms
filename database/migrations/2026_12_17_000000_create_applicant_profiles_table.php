<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What an applicant (role "applicant", signed up at /apply) tells HR about themselves. One row per applicant. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            // 'new' = never worked at DA, 'past_employee' = former COS/JO/other staff (see ApplicantProfile::TYPES).
            $table->string('applicant_type', 20)->index();

            // Past employees only (the owner's COS/JO reapplication survey). Names are stored as text, like employee_profiles.
            $table->string('employment_status', 60)->nullable();      // "COS", "JO" or what the person typed
            $table->string('present_division')->nullable();
            $table->string('present_unit')->nullable();
            $table->string('present_position')->nullable();
            $table->decimal('monthly_rate', 10, 2)->nullable();
            $table->date('first_hired_on')->nullable();               // day is always 1: only month and year are asked
            $table->string('stay_preference', 10)->nullable();        // stay | change | open (ApplicantProfile::STAY)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_profiles');
    }
};
