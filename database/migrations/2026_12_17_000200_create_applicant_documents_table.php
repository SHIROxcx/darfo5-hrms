<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An applicant's trainings, certificates and similar proof, each with an optional file on the private disk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('type', 20);                       // training | certificate | other (ApplicantDocument::TYPES)
            $table->string('issuer')->nullable();             // who conducted or issued it
            $table->date('issued_on')->nullable();
            $table->unsignedSmallInteger('hours')->nullable();
            $table->string('file_path')->nullable();          // "applicant/{userId}/{random}.pdf" on the private disk
            $table->string('original_name')->nullable();
            $table->unsignedInteger('size')->nullable();      // bytes
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_documents');
    }
};
