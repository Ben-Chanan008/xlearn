<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->longText('assignment_file')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Missed rows have no file and can't survive the NOT NULL column
        DB::table('assignment_submissions')->whereNull('assignment_file')->delete();

        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->longText('assignment_file')->nullable(false)->change();
        });
    }
};
