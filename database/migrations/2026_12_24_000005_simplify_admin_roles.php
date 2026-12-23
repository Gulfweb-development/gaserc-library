<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Admin roles become three fixed levels: super_admin, editor (add/edit letters) and viewer.
 * "employee" is renamed to "editor"; "administrator" holders move to it; "panel_user" (unused) goes,
 * and so do permissions for the removed Contact page and StatsOverview widget.
 */
return new class extends Migration
{
    public function up(): void
    {
        $roles = DB::table('roles')->where('guard_name', 'admin');
        $id = fn (string $name) => (clone $roles)->where('name', $name)->value('id');

        if (($employee = $id('employee')) && ! $id('editor')) {
            DB::table('roles')->where('id', $employee)->update(['name' => 'editor']);
        }

        if (($administrator = $id('administrator')) && ($editor = $id('editor'))) {
            $holders = DB::table('model_has_roles')->where('role_id', $administrator)->get();
            foreach ($holders as $row) {
                DB::table('model_has_roles')->insertOrIgnore(['role_id' => $editor, 'model_type' => $row->model_type, 'model_id' => $row->model_id]);
            }
        }

        (clone $roles)->whereIn('name', ['administrator', 'panel_user'])->delete();

        DB::table('permissions')->where('guard_name', 'admin')
            ->where(fn ($q) => $q->where('name', 'like', '%:Contact')->orWhere('name', 'like', '%:StatsOverview'))
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Not reversible: removed roles had no holders, and editor keeps employee's permissions.
    }
};
