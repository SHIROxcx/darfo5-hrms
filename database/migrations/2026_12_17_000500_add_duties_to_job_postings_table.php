<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "What you'll do": the job's main duties, one per line. The other text parts (about, who we're looking for) already exist. */
    public function up(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->text('duties')->nullable()->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('job_postings', function (Blueprint $table) {
            $table->dropColumn('duties');
        });
    }
};
