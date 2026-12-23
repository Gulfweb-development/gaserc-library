<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('correspondence_attachements')) {
            return;
        }

        Schema::create('correspondence_attachements', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->string('Name', 500);
            $table->binary('Attachement_File')->nullable();
            $table->integer('Correspondence_ID');
            $table->foreign('Correspondence_ID', 'FK_Correspondence_Attachements_Correspondence')->references('ID')->on('correspondence')->cascadeOnDelete();
        });

        // Blueprint::binary() makes BLOB (64KB); attachments need LONGBLOB.
        if (DB::getDriverName() !== 'sqlite') { // SQLite (tests) has no MODIFY and BLOB is unbounded there.
            DB::statement('ALTER TABLE `correspondence_attachements` MODIFY `Attachement_File` LONGBLOB NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_attachements');
    }
};
