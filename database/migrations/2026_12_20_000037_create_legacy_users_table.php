<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Legacy GASERC table (imported from MSSQL). Skips if the table already exists.
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('legacy_users')) {
            return;
        }

        Schema::create('legacy_users', function (Blueprint $table) {
            $table->string('UserId', 128);
            $table->string('Email', 256)->nullable();
            $table->boolean('EmailConfirmed');
            $table->longText('PasswordHash')->nullable();
            $table->longText('SecurityStamp')->nullable();
            $table->longText('PhoneNumber')->nullable();
            $table->boolean('PhoneNumberConfirmed');
            $table->boolean('TwoFactorEnabled');
            $table->dateTime('LockoutEndDateUtc', 3)->nullable();
            $table->boolean('LockoutEnabled');
            $table->integer('AccessFailedCount');
            $table->string('UserName', 256);
            $table->string('Discriminator', 128);
            $table->string('Pages', 128)->nullable();
            $table->primary(['UserId']);
            $table->unique('UserName', 'UserNameIndex');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_users');
    }
};
