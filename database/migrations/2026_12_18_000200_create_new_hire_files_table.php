<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The scanned requirements a new hire uploads (one file per requirement), on the private disk. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('new_hire_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('requirement', 40);                // a key of App\Support\NewHireRequirements::ITEMS
            $table->string('file_path');                      // "new-hire/{userId}/{random}.pdf" on the private disk
            $table->string('original_name')->nullable();
            $table->unsignedInteger('size')->nullable();      // bytes
            $table->timestamps();

            $table->unique(['user_id', 'requirement']);       // a new upload replaces the old one
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('new_hire_files');
    }
};
