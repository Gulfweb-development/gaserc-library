<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legacy_roles')) {
            return;
        }

        Schema::create('legacy_roles', function (Blueprint $table) {
            $table->string('Id', 128);
            $table->string('Name', 256);
            $table->primary(['Id']);
            $table->unique('Name', 'RoleNameIndex');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_roles');
    }
};
