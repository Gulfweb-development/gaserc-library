<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employeedocuments')) {
            return;
        }

        Schema::create('employeedocuments', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 500);
            $table->dateTime('FromDate');
            $table->dateTime('ToDate');
            $table->integer('EmployeeID');
            $table->integer('DocumentID');
            $table->foreign('DocumentID', 'FK_EmployeeDocuments_EmployeeDocumentsType')->references('ID')->on('employeedocumentstype');
            $table->foreign('EmployeeID', 'FK_EmployeeDocuments_Employees')->references('ID')->on('employees');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employeedocuments');
    }
};
