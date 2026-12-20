<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('administrative_category')) {
            return;
        }

        Schema::create('administrative_category', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 300);
            $table->longText('Notes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('administrative_category');
    }
};
