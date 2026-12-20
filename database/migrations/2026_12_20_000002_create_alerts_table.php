<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('alerts')) {
            return;
        }

        Schema::create('alerts', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->dateTime('DueDate');
            $table->string('Title', 500);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts');
    }
};
