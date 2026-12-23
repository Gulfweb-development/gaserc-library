<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Per-account limits on which letters can be seen (admins now, staff users later).
// No rows for an account = no limit on that dimension.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_access', function (Blueprint $table) {
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->morphs('accessor');
            $table->primary(['unit_id', 'accessor_type', 'accessor_id']);
        });

        Schema::create('general_category_access', function (Blueprint $table) {
            $table->foreignId('general_category_id')->constrained()->cascadeOnDelete();
            $table->morphs('accessor');
            $table->primary(['general_category_id', 'accessor_type', 'accessor_id'], 'general_category_access_primary');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('general_category_access');
        Schema::dropIfExists('unit_access');
    }
};
