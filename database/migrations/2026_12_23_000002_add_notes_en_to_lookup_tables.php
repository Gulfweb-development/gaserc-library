<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// English description next to the Arabic one (`notes`), like name / name_en.
return new class extends Migration
{
    private const TABLES = [
        'general_categories', 'message_types', 'school_years', 'correspondence_countries',
        'units', 'financial_categories', 'administrative_categories', 'programs',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->text('notes_en')->nullable()->after('notes'));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('notes_en'));
        }
    }
};
