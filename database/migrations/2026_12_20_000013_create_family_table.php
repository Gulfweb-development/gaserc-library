<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('family')) {
            return;
        }

        Schema::create('family', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->integer('Size');
            $table->string('Name', 200);
            $table->dateTime('BirthDate');
            $table->string('NID', 50);
            $table->integer('EmployeeID');
            $table->foreign('EmployeeID', 'FK_Family_Employees')->references('ID')->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('family');
    }
};
