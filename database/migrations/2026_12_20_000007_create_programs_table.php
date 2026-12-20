<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('programs')) {
            return;
        }

        Schema::create('programs', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Code', 50)->nullable();
            $table->string('Name', 300);
            $table->longText('Notes')->nullable();
            $table->integer('Tournament_ID');
            $table->foreign('Tournament_ID', 'FK_Programs_Tournament')->references('ID')->on('tournament');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
