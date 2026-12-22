<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

// Front-end (user guard) access. Registered users start with no role and see only public details;
// admins grant the "staff" role (or a custom one) from the Users page.
return new class extends Migration
{
    private const PERMISSIONS = ['view correspondence details', 'download correspondence files'];

    public function up(): void
    {
        foreach (self::PERMISSIONS as $name) {
            Permission::findOrCreate($name, 'user');
        }

        Role::findOrCreate('staff', 'user')->givePermissionTo(self::PERMISSIONS);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Role::where(['name' => 'staff', 'guard_name' => 'user'])->delete();
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'user')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
