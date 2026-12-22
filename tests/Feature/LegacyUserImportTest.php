<?php

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $user = fn (string $id, string $email, string $pages) => [
        'UserId' => $id, 'Email' => $email, 'UserName' => $email, 'Pages' => $pages, 'Discriminator' => 'ApplicationUser',
        'EmailConfirmed' => 0, 'PhoneNumberConfirmed' => 0, 'TwoFactorEnabled' => 0, 'LockoutEnabled' => 0, 'AccessFailedCount' => 0,
        'PasswordHash' => 'legacy-hash',
    ];
    DB::table('legacy_roles')->insert([['Id' => '1', 'Name' => 'Administrator'], ['Id' => '2', 'Name' => 'Employee']]);
    DB::table('legacy_users')->insert([
        $user('a', 'Clerk@Example.com', 'Archive,Employees,Correspondence,'),
        $user('b', 'boss@example.com', 'Correspondence,Setting'),
        $user('c', 'reader@example.com', 'Archive,'),
        $user('d', 'admin@demo.com', 'Employees,Archive,Correspondence,Setting'),
    ]);
    DB::table('userroles')->insert(['UserId' => 'd', 'RoleId' => '1']);
});

it('creates admins with roles mapped from legacy pages', function () {
    $this->artisan('legacy:import-users')->assertSuccessful();

    expect(Admin::where('email', 'clerk@example.com')->first()->getRoleNames()->all())->toBe(['employee'])
        ->and(Admin::where('email', 'boss@example.com')->first()->getRoleNames()->all())->toBe(['administrator'])
        ->and(Admin::where('email', 'reader@example.com')->first()->getRoleNames()->all())->toBe(['viewer'])
        // demo.com belongs to a third party: never imported.
        ->and(Admin::where('email', 'admin@demo.com')->exists())->toBeFalse()
        // Legacy hashes are not reused.
        ->and(Hash::check('legacy-hash', Admin::where('email', 'boss@example.com')->value('password')))->toBeFalse();

    $employee = Role::findByName('employee', 'admin');
    expect($employee->hasPermissionTo('Update:Correspondence'))->toBeTrue()
        ->and($employee->hasPermissionTo('Delete:Correspondence'))->toBeFalse()
        ->and(Role::findByName('viewer', 'admin')->hasPermissionTo('Update:Correspondence'))->toBeFalse();
});

it('is safe to re-run and keeps role edits', function () {
    $this->artisan('legacy:import-users')->assertSuccessful();
    Role::findByName('viewer', 'admin')->givePermissionTo('Update:Correspondence');
    $password = Admin::where('email', 'clerk@example.com')->value('password');

    $this->artisan('legacy:import-users')->assertSuccessful();

    expect(Admin::count())->toBe(3)
        ->and(Admin::where('email', 'clerk@example.com')->value('password'))->toBe($password)
        ->and(Role::findByName('viewer', 'admin')->hasPermissionTo('Update:Correspondence'))->toBeTrue();
});
