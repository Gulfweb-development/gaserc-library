<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('archive')) {
            return;
        }

        Schema::create('archive', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Title', 500)->nullable();
            $table->dateTime('Create_Date')->nullable();
            $table->integer('General_Category_ID')->nullable();
            $table->integer('Tournament_ID')->nullable();
            $table->integer('Program_ID')->nullable();
            $table->string('ProgramNo', 50)->nullable();
            $table->longText('Stuff')->nullable();
            $table->longText('Notes')->nullable();
            $table->integer('DocTypeID')->nullable();
            $table->foreign('DocTypeID', 'FK_Archive_DocumentType')->references('ID')->on('documenttype');
            $table->foreign('General_Category_ID', 'FK_Archive_General_Category')->references('ID')->on('general_category');
            $table->foreign('Program_ID', 'FK_Archive_Programs')->references('ID')->on('programs');
            $table->foreign('Tournament_ID', 'FK_Archive_Tournament')->references('ID')->on('tournament');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive');
    }
};
