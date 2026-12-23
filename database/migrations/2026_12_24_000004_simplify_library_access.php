<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Library access becomes one level per user (public / full / selected units) plus a download flag,
 * replacing user-guard roles, permissions and category limits.
 */
return new class extends Migration
{
    private const USER = 'App\\Models\\User';

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('access', 10)->default('public')->after('is_active');
            $table->boolean('can_download')->default(false)->after('access');
        });

        // Users holding a permission, directly or through one of their roles.
        $holders = fn (string $permission) => DB::table('model_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'model_has_permissions.permission_id')
            ->where('model_type', self::USER)->where('permissions.name', $permission)
            ->pluck('model_id')
            ->merge(DB::table('model_has_roles')
                ->join('role_has_permissions', 'role_has_permissions.role_id', '=', 'model_has_roles.role_id')
                ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                ->where('model_type', self::USER)->where('permissions.name', $permission)
                ->pluck('model_id'));

        $limited = DB::table('unit_access')->where('accessor_type', self::USER)->pluck('accessor_id');
        $readers = $holders('view correspondence details');

        DB::table('users')->whereIn('id', $readers)->update(['access' => 'full']);
        DB::table('users')->whereIn('id', $readers->intersect($limited))->update(['access' => 'units']);
        DB::table('users')->whereIn('id', $readers->intersect($holders('download correspondence files')))->update(['can_download' => true]);

        // Unit limits only mean something for "units" users; category limits are gone for library users.
        DB::table('unit_access')->where('accessor_type', self::USER)->whereNotIn('accessor_id', $readers->intersect($limited))->delete();
        DB::table('general_category_access')->where('accessor_type', self::USER)->delete();

        DB::table('model_has_roles')->where('model_type', self::USER)->delete();
        DB::table('model_has_permissions')->where('model_type', self::USER)->delete();
        DB::table('roles')->where('guard_name', 'user')->delete();
        DB::table('permissions')->where('guard_name', 'user')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Roles are not rebuilt: re-run 2026_12_22_000006_create_staff_permissions and reassign by hand.
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['access', 'can_download']));
    }
};
