<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('penalty')) {
            return;
        }

        Schema::create('penalty', function (Blueprint $table) {
            $table->integer('Id', true);
            $table->integer('PenaltyTypeID');
            $table->dateTime('DueDate');
            $table->integer('EmployeeID');
            $table->foreign('EmployeeID', 'FK_Penalty_Employees')->references('ID')->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('penalty');
    }
};
