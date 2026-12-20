<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('training')) {
            return;
        }

        Schema::create('training', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Title', 200);
            $table->string('Place', 200);
            $table->dateTime('DueDate');
            $table->string('Duration', 50);
            $table->integer('EmployeeID');
            $table->foreign('EmployeeID', 'FK_Training_Employees')->references('ID')->on('employees')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('training');
    }
};
