<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Site app, Goals → Learn: learn anything, on your own curve. Each learning item (table languages) gets
 * its length in months (1–36; the language courses use 36) and the unit progress is counted in
 * (words, lessons, chapters…; stage targets and the study log use it).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement("ALTER TABLE languages
            ADD COLUMN months INT NOT NULL DEFAULT 36 CHECK (months BETWEEN 1 AND 36) AFTER start,
            ADD COLUMN unit VARCHAR(30) NOT NULL DEFAULT 'words' AFTER months");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }
        DB::statement('ALTER TABLE languages DROP COLUMN unit, DROP COLUMN months');
    }
};
