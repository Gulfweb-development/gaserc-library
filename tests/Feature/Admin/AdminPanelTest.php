<?php

use App\Filament\Resources\Admins\Pages\CreateAdmin;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Admin;
use App\Filament\Pages\General;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Filament\Auth\Login;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Jacobtims\FilamentLogger\Resources\ActivityResource\Pages\ListActivities;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

/**
 * Mirrors scripts/migrate.sh: Shield generates the permissions and super_admin gets all of them
 * (super_admin is a plain role here, not a gate bypass).
 */
function superAdmin(array $attributes = []): Admin
{
    test()->artisan('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin'])
        ->assertSuccessful();

    $role = Role::findOrCreate('super_admin', 'admin');
    $role->syncPermissions(Permission::where('guard_name', 'admin')->get());

    $admin = Admin::factory()->create($attributes);
    $admin->assignRole($role);

    return $admin;
}

test('guests are redirected to the admin login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

test('the admin login page renders', function () {
    $this->get('/admin/login')->assertOk()->assertSee('Sign in');
});

test('admins can log in with valid credentials', function () {
    $admin = superAdmin(['password' => 'Admin@12345']);

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'Admin@12345'])
        ->call('authenticate')
        ->assertHasNoFormErrors()
        ->assertRedirect(Filament::getUrl());

    $this->assertAuthenticatedAs($admin, 'admin');
});

test('admins cannot log in with an invalid password', function () {
    $admin = superAdmin(['password' => 'Admin@12345']);

    Livewire::test(Login::class)
        ->fillForm(['email' => $admin->email, 'password' => 'wrong-password'])
        ->call('authenticate')
        ->assertHasFormErrors(['email']);

    $this->assertGuest('admin');
});

test('super admins can open every panel page', function (string $uri) {
    $this->actingAs(superAdmin(), 'admin')
        ->get($uri)
        ->assertOk();
})->with([
    'dashboard' => '/admin',
    'admins' => '/admin/admins',
    'create admin' => '/admin/admins/create',
    'users' => '/admin/users',
    'create user' => '/admin/users/create',
    'roles' => '/admin/shield/roles',
    'create role' => '/admin/shield/roles/create',
    'general settings' => '/admin/general',
    'contact settings' => '/admin/contact',
    'activity logs' => '/admin/activity-logs',
    'log viewer' => '/admin/logs',
]);

test('admins without a role cannot manage users', function () {
    $this->actingAs(Admin::factory()->create(['email' => 'no-logs@example.com']), 'admin')
        ->get('/admin/users')
        ->assertForbidden();
});

test('super admins can create a user', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'mobile' => '99887766',
            'password' => 'Secret-Passw0rd',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'jane@example.com');

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Jane Doe')
        ->and($user->mobile)->toBe('99887766');
});

test('user creation validates required and unique fields', function () {
    $this->actingAs(superAdmin(), 'admin');
    User::factory()->create(['email' => 'taken@example.com']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => '', 'email' => 'taken@example.com', 'password' => ''])
        ->call('create')
        ->assertHasFormErrors(['name' => 'required', 'email' => 'unique', 'password' => 'required']);
});

test('super admins can edit a user', function () {
    $this->actingAs(superAdmin(), 'admin');
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['name' => 'Renamed User'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->name)->toBe('Renamed User');
});

test('the users table lists and searches users', function () {
    $this->actingAs(superAdmin(), 'admin');
    $users = User::factory()->count(3)->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords($users)
        ->searchTable($users->first()->email)
        ->assertCanSeeTableRecords($users->take(1))
        ->assertCanNotSeeTableRecords($users->skip(1));
});

test('super admins can create an admin with a role', function () {
    $this->actingAs(superAdmin(), 'admin');
    $role = Role::findOrCreate('panel_user', 'admin');

    Livewire::test(CreateAdmin::class)
        ->fillForm([
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'mobile' => '55443322',
            'password' => 'Secret-Passw0rd',
            'roles' => [$role->getKey()],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Admin::firstWhere('email', 'second@example.com')->hasRole('panel_user'))->toBeTrue();
});

test('activity log filters can be applied', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(ListActivities::class)
        ->filterTable('old_properties', ['old' => 'name'])
        ->assertOk()
        ->filterTable('new_properties', ['new' => 'name'])
        ->assertOk()
        ->resetTableFilters()
        ->assertOk();
});

test('the log viewer needs the ViewLogs permission', function () {
    $this->actingAs(Admin::factory()->create(['email' => 'no-logs@example.com']), 'admin')
        ->get('/admin/logs')
        ->assertForbidden();
});

test('super admins can open the log viewer', function () {
    $this->actingAs(superAdmin(), 'admin')
        ->get('/admin/logs')
        ->assertOk();
});

test('user updates are logged with old and new values, and the old values filter finds them', function () {
    $this->actingAs(superAdmin(), 'admin');
    $user = User::factory()->create(['name' => 'Before Name']);

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['name' => 'After Name'])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::where('subject_type', $user->getMorphClass())->where('event', 'Updated')->latest('id')->first();

    expect($activity->properties['old']['name'])->toBe('Before Name')
        ->and($activity->properties['attributes']['name'])->toBe('After Name')
        ->and($activity->properties['attributes'])->not->toHaveKey('password');

    Livewire::test(ListActivities::class)
        ->filterTable('old_properties', ['old' => 'Before Name'])
        ->assertCanSeeTableRecords([$activity]);
});

test('saving a settings page is logged with old and new values', function () {
    $this->actingAs(superAdmin(), 'admin');
    $previous = app(GeneralSettings::class)->website_name;

    Livewire::test(General::class)
        ->fillForm(['website_name' => 'Renamed Site'])
        ->call('save')
        ->assertHasNoFormErrors();

    $activity = Activity::where('log_name', 'Settings')->latest('id')->first();

    expect($activity->description)->toStartWith('General settings Updated by')
        ->and($activity->properties['attributes'])->toBe(['website_name' => 'Renamed Site'])
        ->and($activity->properties['old'])->toBe(['website_name' => $previous]);
});
