<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Library dashboard: saved and recently viewed letters per user, search history, and the user's organisation.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('organization')->nullable()->after('mobile');
        });

        Schema::create('correspondence_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('correspondence_id')->constrained()->cascadeOnDelete();
            $table->timestamp('saved_at')->nullable()->index();
            $table->timestamp('viewed_at')->nullable()->index();
            $table->unique(['user_id', 'correspondence_id']);
        });

        Schema::create('search_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('term');
            $table->timestamps();
            $table->index(['user_id', 'updated_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_histories');
        Schema::dropIfExists('correspondence_user');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('organization'));
    }
};
