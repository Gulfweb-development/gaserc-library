<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vacations')) {
            return;
        }

        Schema::create('vacations', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->dateTime('FromDate');
            $table->dateTime('ToDate');
            $table->integer('VacationTypeID');
            $table->integer('EmployeeID');
            $table->foreign('EmployeeID', 'FK_Vacations_Employees')->references('ID')->on('employees')->cascadeOnDelete();
            $table->foreign('VacationTypeID', 'FK_Vacations_VacationType')->references('ID')->on('vacationtype');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vacations');
    }
};
