<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Simple name/notes lookups. legacy_id = source row ID, used by `legacy:import` to stay re-runnable.
    private const LOOKUPS = [
        'general_categories',
        'message_types',
        'school_years',
        'correspondence_countries',
        'units',
        'financial_categories',
        'administrative_categories',
    ];

    public function up(): void
    {
        foreach (self::LOOKUPS as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('legacy_id')->nullable()->unique();
                $table->string('name', 500);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->foreignId('school_year_id')->constrained('school_years');
            $table->string('code', 50)->nullable();
            $table->string('name', 500);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');

        foreach (array_reverse(self::LOOKUPS) as $name) {
            Schema::dropIfExists($name);
        }
    }
};
