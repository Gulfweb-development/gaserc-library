<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Creates panel admins for legacy (ASP.NET Identity) users. Legacy password hashes can't be reused,
 * so each new admin gets a random password and must use "Forgot password".
 * Re-runnable: existing admins (matched by email) are left untouched, and role permissions are only
 * set when a role is first created, so later edits in the panel survive.
 */
class ImportLegacyUsers extends Command
{
    protected $signature = 'legacy:import-users';

    protected $description = 'Create admins and roles for legacy users (safe to re-run)';

    // demo.com is a real third-party domain: a password reset sent there would hand someone else the account.
    private const SKIPPED_DOMAINS = ['demo.com'];

    private const LOOKUPS = ['GeneralCategory', 'MessageType', 'SchoolYear', 'CorrespondenceCountry', 'Unit', 'FinancialCategory', 'AdministrativeCategory', 'Program'];

    public function handle(): int
    {
        $roles = $this->roles();
        $report = [];

        $legacyRoles = DB::table('userroles')->join('legacy_roles', 'legacy_roles.Id', '=', 'userroles.RoleId')
            ->pluck('legacy_roles.Name', 'userroles.UserId');

        foreach (DB::table('legacy_users')->orderBy('Email')->get() as $user) {
            $email = Str::lower(trim($user->Email ?: $user->UserName));
            $role = $roles[$this->roleFor($legacyRoles[$user->UserId] ?? null, (string) $user->Pages)];

            if (in_array(Str::after($email, '@'), self::SKIPPED_DOMAINS, true)) {
                $report[] = [$email, '-', 'skipped (demo account)'];

                continue;
            }

            if (Admin::where('email', $email)->exists()) {
                $report[] = [$email, '-', 'already an admin, unchanged'];

                continue;
            }

            $admin = Admin::create(['name' => $email, 'email' => $email, 'password' => Str::password(40)]);
            $admin->assignRole($role);
            $report[] = [$email, $role->name, 'created, needs password reset'];
        }

        $this->table(['Email', 'Role', 'Result'], $report);

        return self::SUCCESS;
    }

    private function roleFor(?string $legacyRole, string $pages): string
    {
        return match (true) {
            $legacyRole === 'Administrator', str_contains($pages, 'Setting') => 'administrator',
            str_contains($pages, 'Correspondence'), $legacyRole === 'Employee' => 'employee',
            default => 'viewer',
        };
    }

    /** @return array<string, Role> */
    private function roles(): array
    {
        $this->callSilently('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin']);

        $lookupView = collect(self::LOOKUPS)->flatMap(fn ($m) => ["ViewAny:$m", "View:$m"]);
        $lookupAll = collect(self::LOOKUPS)->flatMap(fn ($m) => ["ViewAny:$m", "View:$m", "Create:$m", "Update:$m", "Delete:$m"]);

        $sets = [
            'administrator' => $lookupAll->merge(['ViewAny:Correspondence', 'View:Correspondence', 'Create:Correspondence', 'Update:Correspondence', 'Delete:Correspondence', 'DeleteAny:Correspondence']),
            'employee' => $lookupView->merge(['ViewAny:Correspondence', 'View:Correspondence', 'Create:Correspondence', 'Update:Correspondence']),
            'viewer' => $lookupView->merge(['ViewAny:Correspondence', 'View:Correspondence']),
        ];

        return collect($sets)->map(function ($permissions, $name) {
            $role = Role::firstOrCreate(['name' => $name, 'guard_name' => 'admin']);
            if ($role->wasRecentlyCreated) {
                $role->syncPermissions(Permission::where('guard_name', 'admin')->whereIn('name', $permissions)->get());
            }

            return $role;
        })->all();
    }
}
