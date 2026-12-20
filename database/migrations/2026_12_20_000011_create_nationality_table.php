<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nationality')) {
            return;
        }

        Schema::create('nationality', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('englishname', 500);
            $table->string('Name', 500);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nationality');
    }
};
