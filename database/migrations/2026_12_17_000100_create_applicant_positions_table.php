<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** An applicant's past positions at DA, and the (at most 2) positions they want next. One row each. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10);                       // 'past' | 'desired' (ApplicantPosition::KINDS)
            $table->string('position');
            $table->string('division')->nullable();           // past rows only
            $table->string('unit')->nullable();               // past rows only
            $table->unsignedSmallInteger('year_from')->nullable();
            $table->unsignedSmallInteger('year_to')->nullable();   // empty = still there
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['user_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_positions');
    }
};
