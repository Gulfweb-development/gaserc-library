<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('qualification')) {
            return;
        }

        Schema::create('qualification', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 50);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qualification');
    }
};
