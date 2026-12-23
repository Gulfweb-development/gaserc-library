<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// New registrations wait for an admin to approve or reject them; null reviewed_at = pending.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('reviewed_at')->nullable()->after('is_active');
        });

        // Accounts that already have a library role were approved before this column existed.
        DB::table('users')
            ->whereIn('id', DB::table('model_has_roles')->where('model_type', 'App\\Models\\User')->select('model_id'))
            ->update(['reviewed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('reviewed_at'));
    }
};
