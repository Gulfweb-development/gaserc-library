<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('archivedocument')) {
            return;
        }

        Schema::create('archivedocument', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 500);
            $table->integer('ArchiveID');
            $table->foreign('ArchiveID', 'FK_ArchiveDocument_Archive')->references('ID')->on('archive')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archivedocument');
    }
};
