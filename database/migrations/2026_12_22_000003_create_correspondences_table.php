<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('correspondences', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->string('code', 100)->unique();
            $table->string('barcode', 100)->nullable();
            $table->string('subject', 500);
            $table->string('side', 500)->nullable();
            $table->date('message_date')->nullable()->index();
            $table->foreignId('message_type_id')->nullable()->constrained();
            $table->foreignId('general_category_id')->nullable()->constrained();
            $table->foreignId('financial_category_id')->nullable()->constrained();
            $table->foreignId('administrative_category_id')->nullable()->constrained();
            $table->foreignId('school_year_id')->nullable()->constrained();
            $table->foreignId('program_id')->nullable()->constrained();
            $table->foreignId('correspondence_country_id')->nullable()->constrained();
            $table->foreignId('parent_id')->nullable()->constrained('correspondences')->nullOnDelete();
            // Raw legacy reference; kept because some values match no letter code.
            $table->string('parent_code', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('correspondence_unit', function (Blueprint $table) {
            $table->foreignId('correspondence_id')->constrained()->cascadeOnDelete();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->primary(['correspondence_id', 'unit_id']);
        });

        Schema::create('correspondence_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('legacy_id')->nullable()->unique();
            $table->foreignId('correspondence_id')->constrained()->cascadeOnDelete();
            $table->string('name', 500);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence_attachments');
        Schema::dropIfExists('correspondence_unit');
        Schema::dropIfExists('correspondences');
    }
};
