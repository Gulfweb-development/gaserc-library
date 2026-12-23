<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// English versions next to the Arabic fields (legacy data is Arabic; English is optional).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('correspondences', function (Blueprint $table) {
            $table->string('subject_en', 500)->nullable()->after('subject');
            $table->string('side_en', 500)->nullable()->after('side');
        });

        Schema::table('correspondence_attachments', function (Blueprint $table) {
            $table->string('name_en', 500)->nullable()->after('name');
        });
    }

    public function down(): void
    {
        Schema::table('correspondences', fn (Blueprint $table) => $table->dropColumn(['subject_en', 'side_en']));
        Schema::table('correspondence_attachments', fn (Blueprint $table) => $table->dropColumn('name_en'));
    }
};
