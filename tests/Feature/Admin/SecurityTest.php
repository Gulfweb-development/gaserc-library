<?php

use App\Filament\Auth\Login;
use App\Filament\Pages\General;
use App\Filament\Resources\Admins\Pages\CreateAdmin;
use App\Filament\Resources\Admins\Pages\EditAdmin;
use App\Filament\Resources\Admins\Pages\ListAdmins;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\UserResource;
use App\Models\Admin;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\LoginLink\LoginLinkServiceProvider;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('public');
});

function adminWith(array $permissions, string $role = 'staff'): Admin
{
    $role = Role::findOrCreate($role, 'admin');
    $role->syncPermissions(array_map(fn ($name) => Permission::findOrCreate($name, 'admin'), $permissions));

    return tap(Admin::factory()->create(), fn (Admin $admin) => $admin->assignRole($role));
}

test('admins without a role cannot open the panel', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')->get('/admin')->assertForbidden();
});

test('settings pages need their permission', function (string $uri) {
    $this->actingAs(adminWith(['ViewAny:User']), 'admin')->get($uri)->assertForbidden();
})->with(['/admin/general']);

test('bulk delete needs DeleteAny and Delete', function () {
    $users = User::factory()->count(2)->create();

    $this->actingAs(adminWith(['ViewAny:User']), 'admin');
    Livewire::test(ListUsers::class)->assertTableBulkActionHidden('delete');

    $this->actingAs(adminWith(['ViewAny:User', 'DeleteAny:User'], 'half'), 'admin');
    Livewire::test(ListUsers::class)->callTableBulkAction('delete', $users);
    expect(User::count())->toBe(2);

    $this->actingAs(adminWith(['ViewAny:User', 'DeleteAny:User', 'Delete:User'], 'full'), 'admin');
    Livewire::test(ListUsers::class)->callTableBulkAction('delete', $users);
    expect(User::count())->toBe(0);
});

test('other admins cannot edit or delete super admins, nor themselves be deleted by bulk', function () {
    $super = adminWith([], 'super_admin');
    $this->actingAs($admin = adminWith(['ViewAny:Admin', 'Update:Admin', 'Delete:Admin', 'DeleteAny:Admin']), 'admin');

    $this->get("/admin/admins/{$super->id}/edit")->assertForbidden();
    Livewire::test(ListAdmins::class)->callTableBulkAction('delete', [$super, $admin]);

    expect(Admin::count())->toBe(2);
});

test('only super admins assign roles', function () {
    $superRole = Role::findOrCreate('super_admin', 'admin');
    $this->actingAs($admin = adminWith(['ViewAny:Admin', 'Update:Admin', 'Create:Admin']), 'admin');

    Livewire::test(EditAdmin::class, ['record' => $admin->id])
        ->assertFormFieldHidden('role')
        ->set('data.role', 'super_admin')
        ->call('save');
    expect($admin->fresh()->getRoleNames()->all())->toBe(['staff']);

    Livewire::test(CreateAdmin::class)
        ->fillForm(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Secret-Passw0rd'])
        ->set('data.role', 'super_admin')
        ->call('create');
    expect(Admin::firstWhere('email', 'x@example.com')->hasRole('super_admin'))->toBeFalse();
});

test('role changes by super admins are logged', function () {
    $this->actingAs(adminWith(['ViewAny:Admin', 'Update:Admin'], 'super_admin'), 'admin');
    $target = adminWith([]);
    $editor = Role::findOrCreate('editor', 'admin');

    Livewire::test(EditAdmin::class, ['record' => $target->id])
        ->fillForm(['role' => 'editor'])->call('save')->assertHasNoFormErrors();

    expect($target->fresh()->getRoleNames()->all())->toBe(['editor'])
        ->and(Activity::where('description', 'Admin roles Updated')->first()->properties->toArray())
        ->toEqual(['old' => ['roles' => ['staff']], 'attributes' => ['roles' => ['editor']]]);
});

test('role editors can only grant permissions they hold', function () {
    $this->actingAs($admin = adminWith(['ViewAny:Role', 'Update:Role', 'Create:Role']), 'admin');
    $role = $admin->roles->first();

    expect(RoleResource::grantablePermissions(collect(['Update:Role', 'Delete:Admin']), $role)->all())->toBe(['Update:Role']);

    Permission::findOrCreate('DeleteAny:User', 'admin');
    Livewire::test(EditRole::class, ['record' => $role->id])
        ->set('data.'.UserResource::class, ['DeleteAny:User'])
        ->call('save');
    expect($role->fresh()->hasPermissionTo('DeleteAny:User'))->toBeFalse();

    Livewire::test(CreateRole::class)
        ->fillForm(['name' => 'super_admin'])->call('create')->assertHasFormErrors(['name']);
});

test('the super_admin role is protected', function () {
    $super = adminWith(['ViewAny:Role', 'Update:Role', 'Delete:Role'], 'super_admin');
    $role = $super->roles->first();

    expect($super->can('delete', $role))->toBeFalse()
        ->and($super->can('update', $role))->toBeTrue()
        ->and(adminWith(['Update:Role'])->can('update', $role))->toBeFalse();
});

test('weak passwords are rejected', function () {
    $this->actingAs(adminWith(['ViewAny:Admin', 'Create:Admin']), 'admin');

    Livewire::test(CreateAdmin::class)
        ->fillForm(['name' => 'X', 'email' => 'x@example.com', 'password' => '1'])
        ->call('create')->assertHasFormErrors(['password']);
});

test('script-capable uploads are rejected', function (UploadedFile $file) {
    $this->actingAs(adminWith(['View:General', 'ViewAny:Admin', 'Create:Admin']), 'admin');

    Livewire::test(CreateAdmin::class)
        ->fillForm(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Secret-Passw0rd', 'image' => $file])
        ->call('create')->assertHasFormErrors(['image']);
    Livewire::test(General::class)->fillForm(['logo' => $file])->call('save')->assertHasFormErrors(['logo']);
    Livewire::test(General::class)->fillForm(['favicon' => $file])->call('save')->assertHasFormErrors(['favicon']);

    expect(Storage::disk('public')->allFiles())->toBe([]);
})->with([
    'html' => [fn () => UploadedFile::fake()->createWithContent('e.html', '<script>alert(1)</script>')],
    'svg' => [fn () => UploadedFile::fake()->createWithContent('e.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>')],
    'image bytes named html' => [fn () => UploadedFile::fake()->createWithContent('e.html', UploadedFile::fake()->image('a.png')->getContent())],
]);

test('real images are accepted', function () {
    $this->actingAs(adminWith(['View:General']), 'admin');

    Livewire::test(General::class)
        ->fillForm(['logo' => UploadedFile::fake()->image('logo.png'), 'favicon' => UploadedFile::fake()->createWithContent('f.ico', file_get_contents(public_path('favicon.ico')))->mimeType('image/vnd.microsoft.icon')])
        ->call('save')->assertHasNoFormErrors();
    expect(setting('general.logo'))->toEndWith('.png');
});

test('temporary uploads are not public', function () {
    expect(config('livewire.temporary_file_upload.disk'))->toBe('local');
});

test('failed logins are logged and an account locks across IPs', function () {
    $admin = adminWith([]);
    $attempt = fn (int $i) => Livewire::withHeaders([])->test(Login::class)
        ->tap(fn () => request()->server->set('REMOTE_ADDR', "10.0.0.$i"))
        ->fillForm(['email' => $admin->email, 'password' => 'wrong'])
        ->call('authenticate');

    foreach (range(1, 10) as $i) {
        cache()->forget('livewire-rate-limiter:'.sha1(Login::class.'|authenticate|127.0.0.1'));
        $attempt($i);
    }

    expect(Activity::where('event', 'Login Failed')->count())->toBeGreaterThan(0)
        ->and(Activity::where('event', 'Login Failed')->first()->properties['email'])->toBe($admin->email);

    $attempt(11)->assertHasErrors(['data.email']);
    $attempt(12);
    expect(Activity::where('event', 'Login Locked')->count())->toBe(1);
    $this->assertGuest('admin');
});

test('mfa can be required', function () {
    config(['auth.admin_mfa_required' => true]);

    // The panel reads this when routes are registered, so only the switch is checked here.
    expect(Filament::getPanel('admin')->isMultiFactorAuthenticationRequired())->toBeTrue()
        ->and(Filament::getPanel('admin')->hasMultiFactorAuthentication())->toBeTrue();
});

test('responses carry security headers', function () {
    $response = $this->get('/admin/login')->assertOk();

    $response->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    expect($response->headers->get('Content-Security-Policy'))->toContain("object-src 'none'");
});

test('the developer login only answers direct loopback requests', function () {
    config(['login-link.allowed_environments' => ['testing']]);
    $admin = adminWith([]);
    $post = fn (array $server) => $this->withServerVariables($server)
        ->post('http://localhost/laravel-login-link-login', ['key' => $admin->id, 'guard' => 'admin']);

    $post(['REMOTE_ADDR' => '127.0.0.1'])->assertRedirect();
    auth('admin')->logout();

    $post(['REMOTE_ADDR' => '203.0.113.5'])->assertForbidden();
    $post(['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.5'])->assertForbidden();
    $this->assertGuest('admin');
})->skip(fn () => ! class_exists(LoginLinkServiceProvider::class), 'dev-only package');

test('the setting directive escapes html', function () {
    expect(Blade::compileString("@setting('general.website_name')"))->toContain('e(setting(');
});

test('language flags render on a host with an underscore', function () {
    $this->actingAs(adminWith([]), 'admin')
        ->get('http://filament_template.test/admin')
        ->assertOk()
        ->assertSee('kuwait.png');
});

test('roles are always saved with the admin guard', function () {
    $this->actingAs(adminWith(['ViewAny:Role', 'Create:Role', 'Update:Role']), 'admin');

    Livewire::test(CreateRole::class)
        ->assertFormFieldDisabled('guard_name')
        ->fillForm(['name' => 'fixed'])
        ->set('data.guard_name', 'user')
        ->call('create')->assertHasFormErrors(['guard_name'])
        ->set('data.guard_name', 'admin')
        ->call('create')->assertHasNoFormErrors();
    $role = Role::firstWhere('name', 'fixed');
    expect($role->guard_name)->toBe('admin');

    Livewire::test(EditRole::class, ['record' => $role->id])
        ->assertFormFieldDisabled('guard_name')
        ->assertFormSet(['guard_name' => 'admin'])
        ->set('data.guard_name', 'user')
        ->call('save')->assertHasFormErrors(['guard_name'])
        ->set('data.guard_name', 'admin')
        ->call('save')->assertHasNoFormErrors();
    expect($role->fresh()->guard_name)->toBe('admin');
});
