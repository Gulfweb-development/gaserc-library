<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacationtype')) {
            return;
        }

        Schema::create('vacationtype', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Title', 50);
            $table->integer('NoDays');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacationtype');
    }
};
