<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('userclaims')) {
            return;
        }

        Schema::create('userclaims', function (Blueprint $table) {
            $table->integer('Id', true);
            $table->longText('UserId')->nullable();
            $table->longText('ClaimType')->nullable();
            $table->longText('ClaimValue')->nullable();
            $table->string('IdentityUser_Id', 128)->nullable();
            $table->index('IdentityUser_Id', 'IX_IdentityUser_Id');
            $table->foreign('IdentityUser_Id', 'FK_UserClaims_Users_IdentityUser_Id')->references('UserId')->on('legacy_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('userclaims');
    }
};
