<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correspondence_attachments', function (Blueprint $table) {
            // ok | missing (no file found) | damaged (file found but unreadable); null = not imported yet.
            $table->string('file_status', 20)->nullable()->index()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('correspondence_attachments', function (Blueprint $table) {
            $table->dropColumn('file_status');
        });
    }
};
