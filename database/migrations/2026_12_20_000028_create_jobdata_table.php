<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('jobdata')) {
            return;
        }

        Schema::create('jobdata', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->integer('EmployeeID')->nullable();
            $table->dateTime('HireDate')->nullable();
            $table->integer('Jobs_ID')->nullable();
            $table->integer('Units_ID')->nullable();
            $table->dateTime('EndDate')->nullable();
            $table->boolean('EndReason')->nullable();
            $table->dateTime('ExtendDate')->nullable();
            $table->longText('Description')->nullable();
            $table->string('JobName', 50)->nullable();
            $table->string('UnitName', 50)->nullable();
            $table->foreign('EmployeeID', 'FK_JobData_Employees')->references('ID')->on('employees')->cascadeOnDelete();
            $table->foreign('Jobs_ID', 'FK_JobData_Jobs')->references('ID')->on('job_titles');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jobdata');
    }
};
