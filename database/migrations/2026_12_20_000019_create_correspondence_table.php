<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('correspondence')) {
            return;
        }

        Schema::create('correspondence', function (Blueprint $table) {
            $table->integer('ID', true);
            $table->dateTime('Create_Date', 3)->nullable();
            $table->string('Code', 100);
            $table->string('BarCode', 100)->nullable();
            $table->boolean('HasBarCode')->nullable();
            $table->boolean('HasAttachements')->nullable();
            $table->integer('General_Category_ID')->nullable();
            $table->integer('Message_Type_ID')->nullable();
            $table->integer('Financial_Category_ID')->nullable();
            $table->integer('Administrative_Category_ID')->nullable();
            $table->integer('Tournament_ID')->nullable();
            $table->boolean('Has_General_Category')->nullable();
            $table->boolean('Has_Financial_Category')->nullable();
            $table->boolean('Has_Administrative_Category')->nullable();
            $table->string('Subject', 300);
            $table->string('Unit', 300)->nullable();
            $table->string('Side', 300)->nullable();
            $table->integer('Country_ID')->nullable();
            $table->integer('Program_ID')->nullable();
            $table->boolean('Has_Country')->nullable();
            $table->string('Parent_Code', 100)->nullable();
            $table->integer('Unit_ID')->nullable();
            $table->dateTime('Message_Date', 3)->nullable();
            $table->unique('Code', 'IX_Correspondence');
            $table->foreign('Administrative_Category_ID', 'FK_Correspondence_Administrative_Category')->references('ID')->on('administrative_category');
            $table->foreign('Country_ID', 'FK_Correspondence_Countries')->references('ID')->on('legacy_countries');
            $table->foreign('Financial_Category_ID', 'FK_Correspondence_Financial_Category')->references('ID')->on('financial_category');
            $table->foreign('General_Category_ID', 'FK_Correspondence_General_Category')->references('ID')->on('general_category');
            $table->foreign('Message_Type_ID', 'FK_Correspondence_Message_Type1')->references('ID')->on('message_type');
            $table->foreign('Tournament_ID', 'FK_Correspondence_Tournament')->references('ID')->on('tournament');
            $table->foreign('Unit_ID', 'FK_Correspondence_Units')->references('ID')->on('units');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('correspondence');
    }
};
