<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees')) {
            return;
        }

        Schema::create('employees', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Code', 50)->nullable();
            $table->string('Name', 500);
            $table->dateTime('BirthDate')->nullable();
            $table->string('BirthPlace', 500)->nullable();
            $table->integer('Gender')->nullable();
            $table->integer('NationalityID')->nullable();
            $table->integer('MartialStatusID')->nullable();
            $table->string('AddessIn', 500)->nullable();
            $table->string('AddessOut', 500)->nullable();
            $table->string('Phone1', 50)->nullable();
            $table->string('Phone2', 50)->nullable();
            $table->string('Email', 50)->nullable();
            $table->string('NID', 12)->nullable();
            $table->string('PassportNo', 50)->nullable();
            $table->dateTime('StartDate')->nullable();
            $table->dateTime('EndDate')->nullable();
            $table->dateTime('StayStartDate')->nullable();
            $table->dateTime('StayEndDate')->nullable();
            $table->string('BankName', 50)->nullable();
            $table->string('IBAN', 50)->nullable();
            $table->string('BankAccountNo', 50)->nullable();
            $table->boolean('InActive')->nullable();
            $table->string('JobTitle', 250)->nullable();
            $table->string('Qualification', 250)->nullable();
            $table->string('Specialization', 250)->nullable();
            $table->string('GraduationGrade', 50)->nullable();
            $table->dateTime('GraduationDate')->nullable();
            $table->foreign('MartialStatusID', 'FK_Employees_MartialStatus')->references('ID')->on('martialstatus')->cascadeOnDelete();
            $table->foreign('NationalityID', 'FK_Employees_Nationality')->references('ID')->on('nationality')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
