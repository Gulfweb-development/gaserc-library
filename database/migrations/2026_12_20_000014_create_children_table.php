<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('children')) {
            return;
        }

        Schema::create('children', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 200);
            $table->boolean('Gender');
            $table->dateTime('BirthDate');
            $table->string('NID', 50);
            $table->integer('FamilyID');
            $table->foreign('FamilyID', 'FK_Children_Family')->references('ID')->on('family');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('children');
    }
};
