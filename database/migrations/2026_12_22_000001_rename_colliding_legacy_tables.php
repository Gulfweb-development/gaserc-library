<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

// The legacy `programs` and `units` tables block the new Laravel-convention tables of the same name.
// Legacy tables have an `ID` column; the new ones don't, so this is safe to re-run.
return new class extends Migration
{
    private const TABLES = ['programs' => 'legacy_programs', 'units' => 'legacy_units'];

    public function up(): void
    {
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($from) && Schema::hasColumn($from, 'ID') && ! Schema::hasTable($to)) {
                Schema::rename($from, $to);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $from => $to) {
            if (Schema::hasTable($to) && ! Schema::hasTable($from)) {
                Schema::rename($to, $from);
            }
        }
    }
};
