<?php

use App\Filament\Auth\Login;
use App\Filament\Pages\General;
use App\Filament\Resources\Admins\Pages\CreateAdmin;
use App\Filament\Resources\Admins\Pages\EditAdmin;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Filament\Widgets\CorrespondencesPerMonthChart;
use App\Filament\Widgets\CorrespondenceStats;
use App\Filament\Widgets\LatestCorrespondences;
use App\Filament\Widgets\LibraryUserStats;
use App\Filament\Widgets\MessageTypeChart;
use App\Filament\Widgets\TopSearchTerms;
use App\Models\Admin;
use App\Models\Unit;
use App\Models\User;
use App\Settings\ContactSettings;
use App\Settings\GeneralSettings;
use App\Settings\MailSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Jacobtims\FilamentLogger\Resources\ActivityResource\Pages\ListActivities;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
});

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

test('super admins can reset a user or admin password, and blank keeps it', function () {
    $this->actingAs(superAdmin(), 'admin');
    $user = User::factory()->create(['password' => 'Old@123456']);
    $admin = Admin::factory()->create(['password' => 'Old@123456'])->assignRole(Role::findOrCreate('editor', 'admin'));

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['password' => 'New@Pass12345'])
        ->call('save')
        ->assertHasNoFormErrors();
    Livewire::test(EditAdmin::class, ['record' => $admin->getRouteKey()])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Hash::check('New@Pass12345', $user->refresh()->password))->toBeTrue()
        ->and(Hash::check('Old@123456', $admin->refresh()->password))->toBeTrue();
});

test('non super admins cannot see the password reset field', function () {
    $editor = Admin::factory()->create();
    $editor->givePermissionTo(Permission::findOrCreate('Update:User', 'admin'), Permission::findOrCreate('View:User', 'admin'), Permission::findOrCreate('ViewAny:User', 'admin'));
    $this->actingAs($editor, 'admin');

    Livewire::test(EditUser::class, ['record' => User::factory()->create()->getRouteKey()])
        ->assertFormFieldHidden('password');
});

test('new registrations can be approved or rejected and the badge counts pending ones', function () {
    [$approve, $reject] = User::factory()->count(2)->create();
    User::factory()->create(['reviewed_at' => now()]);

    expect(UserResource::getNavigationBadge())->toBe('2');

    $this->actingAs(superAdmin(), 'admin');
    Livewire::test(ListUsers::class)
        ->callTableAction('approve', $approve, ['access' => User::ACCESS_UNITS, 'unit_ids' => [Unit::create(['name' => 'Research'])->id], 'can_download' => true])
        ->callTableAction('reject', $reject)
        ->assertHasNoTableActionErrors();

    expect($approve->fresh())->is_active->toBeTrue()->reviewed_at->not->toBeNull()
        ->and($approve->fresh())->access->toBe(User::ACCESS_UNITS)->can_download->toBeTrue()
        ->and($approve->fresh()->accessibleUnits()->count())->toBe(1)
        ->and($reject->fresh())->is_active->toBeFalse()->reviewed_at->not->toBeNull()
        ->and(UserResource::getNavigationBadge())->toBeNull();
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
    Role::findOrCreate('editor', 'admin');

    Livewire::test(CreateAdmin::class)
        ->fillForm([
            'name' => 'Second Admin',
            'email' => 'second@example.com',
            'mobile' => '55443322',
            'password' => 'Secret-Passw0rd',
            'role' => 'editor',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(Admin::firstWhere('email', 'second@example.com')->getRoleNames()->all())->toBe(['editor']);
});

test('the fixed editor and viewer roles cannot be deleted', function () {
    $this->actingAs(superAdmin(), 'admin');

    expect(auth('admin')->user()->can('delete', Role::findOrCreate('editor', 'admin')))->toBeFalse()
        ->and(auth('admin')->user()->can('delete', Role::findOrCreate('custom', 'admin')))->toBeTrue();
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

test('the settings page saves contact and mail tabs and keeps a blank SMTP password', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(General::class)
        ->fillForm(['contact.email' => 'info@example.com', 'mail.host' => 'smtp.example.com', 'mail.port' => '465', 'mail.password' => 'secret-1'])
        ->call('save')->assertHasNoFormErrors();

    Livewire::test(General::class)
        ->assertSchemaStateSet(['mail.password' => null])
        ->fillForm(['website_name_ar' => 'المكتبة'])
        ->call('save')->assertHasNoFormErrors();

    $mail = app(MailSettings::class)->refresh();
    expect(app(ContactSettings::class)->refresh()->email)->toBe('info@example.com')
        ->and($mail->port)->toBe(465)
        ->and($mail->password)->toBe('secret-1')
        ->and(setting('general.website_name_ar'))->toBe('المكتبة');

    $mail->apply();
    expect(config('mail.default'))->toBe('smtp')->and(config('mail.mailers.smtp.host'))->toBe('smtp.example.com');
});

test('the dashboard shows the library widgets', function () {
    $this->actingAs(superAdmin(), 'admin')->get('/admin')->assertOk()
        ->assertSeeLivewire(CorrespondenceStats::class)
        ->assertSeeLivewire(LibraryUserStats::class)
        ->assertSeeLivewire(LatestCorrespondences::class);
});

test('each dashboard widget renders', function (string $widget) {
    $this->actingAs(superAdmin(), 'admin');
    Livewire::test($widget)->assertOk();
})->with([
    CorrespondenceStats::class,
    LibraryUserStats::class,
    CorrespondencesPerMonthChart::class,
    MessageTypeChart::class,
    TopSearchTerms::class,
    LatestCorrespondences::class,
]);

test('seo settings drive robots.txt and the page meta tags', function () {
    $this->actingAs(superAdmin(), 'admin');

    $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /admin');

    Livewire::test(General::class)
        ->fillForm(['seo.allow_indexing' => false, 'seo.google_site_verification' => 'abc123'])
        ->call('save')->assertHasNoFormErrors();

    $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
    $this->get('/')->assertSee('<meta name="robots" content="noindex, nofollow">', false)
        ->assertSee('<meta name="google-site-verification" content="abc123">', false);
});

test('the sidebar links to the public website in a new tab', function () {
    $this->actingAs(superAdmin(), 'admin')->get('/admin')->assertOk()
        ->assertSee('View website')->assertSee(route('home'), false);
});

test('extra robots rules and custom head/body code reach the public site', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(General::class)
        ->fillForm(['seo.robots_extra' => 'Sitemap: https://example.com/sitemap.xml', 'seo.head_code' => '<script>window.pixel=1</script>', 'seo.body_code' => '<noscript>px</noscript>'])
        ->call('save')->assertHasNoFormErrors();

    $this->get('/robots.txt')->assertSee('Sitemap: https://example.com/sitemap.xml');
    $this->get('/')->assertSee('<script>window.pixel=1</script>', false)->assertSee('<noscript>px</noscript>', false);
});

test('only super admins see the custom code fields', function () {
    $staff = Admin::factory()->create();
    $staff->assignRole(Role::firstOrCreate(['name' => 'seo-staff', 'guard_name' => 'admin'])->givePermissionTo(
        Permission::firstOrCreate(['name' => 'View:General', 'guard_name' => 'admin'])
    ));

    $this->actingAs($staff, 'admin');
    Livewire::test(General::class)->assertFormFieldHidden('seo.head_code')->assertFormFieldHidden('seo.body_code');
});
