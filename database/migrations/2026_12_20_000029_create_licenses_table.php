<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('licenses')) {
            return;
        }

        Schema::create('licenses', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Title', 500);
            $table->string('No', 50);
            $table->dateTime('StartDate');
            $table->dateTime('EndDate');
            $table->integer('EmployeeID');
            $table->foreign('EmployeeID', 'FK_Licenses_Employees')->references('ID')->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('licenses');
    }
};
