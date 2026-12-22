<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('userroles')) {
            return;
        }

        Schema::create('userroles', function (Blueprint $table) {
            $table->string('UserId', 128);
            $table->string('RoleId', 128);
            $table->string('IdentityUser_Id', 128)->nullable();
            $table->primary(['UserId', 'RoleId']);
            $table->index('IdentityUser_Id', 'IX_UserRoles_IdentityUser_Id');
            $table->index('RoleId', 'IX_RoleId');
            $table->foreign('RoleId', 'FK_UserRoles_Roles_RoleId')->references('Id')->on('legacy_roles')->cascadeOnDelete();
            $table->foreign('IdentityUser_Id', 'FK_UserRoles_Users_IdentityUser_Id')->references('UserId')->on('legacy_users');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('userroles');
    }
};
