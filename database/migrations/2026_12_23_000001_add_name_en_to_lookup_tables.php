<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// `name` stays the Arabic name (all legacy data is Arabic); `name_en` is the optional English one.
return new class extends Migration
{
    private const TABLES = [
        'general_categories', 'message_types', 'school_years', 'correspondence_countries',
        'units', 'financial_categories', 'administrative_categories', 'programs',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->string('name_en', 500)->nullable()->after('name'));
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('name_en'));
        }
    }
};
