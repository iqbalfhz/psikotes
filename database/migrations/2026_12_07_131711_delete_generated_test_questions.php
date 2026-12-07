<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Drop the leftover bank questions of Deret angka and Hitung cepat, whose questions are now generated.
     */
    public function up(): void
    {
        DB::table('questions')->whereIn('test', ['deret-angka', 'hitung-cepat'])->delete();
    }

    /**
     * The deleted questions are not restored; their text remains in the git history of QuestionSeeder.
     */
    public function down(): void
    {
        //
    }
};
