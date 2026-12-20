<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('education')) {
            return;
        }

        Schema::create('education', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->integer('QualificationID');
            $table->integer('GradeID');
            $table->string('Specialization', 200);
            $table->integer('EmployeeID')->nullable();
            $table->foreign('EmployeeID', 'FK_Education_Employees')->references('ID')->on('employees')->cascadeOnDelete();
            $table->foreign('GradeID', 'FK_Education_Grade')->references('ID')->on('grade');
            $table->foreign('QualificationID', 'FK_Education_Qualification')->references('ID')->on('qualification');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('education');
    }
};
