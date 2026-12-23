<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('userlogins')) {
            return;
        }

        Schema::create('userlogins', function (Blueprint $table) {
            $table->string('LoginProvider', 128);
            $table->string('ProviderKey', 128);
            $table->string('UserId', 128);
            $table->string('IdentityUser_Id', 128)->nullable();
            $table->primary(['LoginProvider', 'ProviderKey', 'UserId']);
            $table->index('IdentityUser_Id', 'IX_UserLogins_IdentityUser_Id');
            $table->foreign('IdentityUser_Id', 'FK_UserLogins_Users_IdentityUser_Id')->references('UserId')->on('legacy_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('userlogins');
    }
};
