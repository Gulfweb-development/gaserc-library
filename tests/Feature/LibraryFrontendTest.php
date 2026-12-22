<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Correspondence;
use App\Models\MessageType;
use App\Models\Unit;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function staff(array $units = [], bool $download = true): User
{
    $user = User::factory()->create();
    $download
        ? $user->assignRole('staff')
        : $user->givePermissionTo('view correspondence details');
    $user->accessibleUnits()->sync(collect($units)->pluck('id'));

    return $user;
}

beforeEach(function () {
    Storage::fake('local');

    $this->research = Unit::create(['name' => 'Research']);
    $this->finance = Unit::create(['name' => 'Finance']);
    $type = MessageType::create(['name' => 'وارد']);

    $this->letter = Correspondence::create(['code' => '913', 'subject' => 'Board meeting', 'side' => 'Ministry of Education', 'message_type_id' => $type->id, 'message_date' => '2024-01-05']);
    $this->letter->units()->attach($this->research);
    $this->attachment = $this->letter->attachments()->create(['name' => 'minutes.pdf', 'file_status' => 'ok']);
    $this->attachment->addMediaFromString('pdf bytes')->usingFileName('minutes.pdf')->toMediaCollection('file');

    $this->other = Correspondence::create(['code' => '914', 'subject' => 'Bank transfer', 'side' => 'National Bank']);
    $this->other->units()->attach($this->finance);
});

test('guests can browse and search the public list', function () {
    $this->get(route('home'))->assertOk()->assertSee('Board meeting')->assertSee('Bank transfer');

    Volt::test('library.index')
        ->set('search', 'Board')
        ->assertSee('Board meeting')
        ->assertDontSee('Bank transfer');
});

test('the public search does not match hidden fields', function () {
    Volt::test('library.index')->set('search', 'Ministry')->assertDontSee('Board meeting');
});

test('guests see only public details and are asked to log in', function () {
    $this->get(route('letters.show', $this->letter))
        ->assertOk()
        ->assertSee('Board meeting')
        ->assertDontSee('Ministry of Education')
        ->assertDontSee('minutes.pdf')
        ->assertSee(route('login'));
});

test('a registered user without a role still sees only public details', function () {
    $this->actingAs(User::factory()->create(), 'user')
        ->get(route('letters.show', $this->letter))
        ->assertOk()
        ->assertDontSee('Ministry of Education')
        ->assertSee(__('Your account does not have access to the full record and its files. Please contact the administrator.'));
});

test('staff see the full record and can download files', function () {
    $this->actingAs(staff(), 'user');

    $this->get(route('letters.show', $this->letter))
        ->assertOk()
        ->assertSee('Ministry of Education')
        ->assertSee('Research')
        ->assertSee(route('library.file', $this->attachment));

    $response = $this->get(route('library.file', $this->attachment));
    $response->assertOk();
    expect($response->streamedContent())->toBe('pdf bytes');
});

test('staff limited to a unit see other letters as public only', function () {
    $this->actingAs(staff(units: [$this->finance]), 'user');

    $this->get(route('letters.show', $this->letter))->assertOk()->assertDontSee('Ministry of Education');
    $this->get(route('letters.show', $this->other))->assertOk()->assertSee('National Bank');
    $this->get(route('library.file', $this->attachment))->assertForbidden();
});

test('details permission without download permission shows no file links', function () {
    $this->actingAs(staff(download: false), 'user');

    $this->get(route('letters.show', $this->letter))
        ->assertSee('Ministry of Education')
        ->assertDontSee(route('library.file', $this->attachment));
    $this->get(route('library.file', $this->attachment))->assertForbidden();
});

test('guests are sent to the library login for files', function () {
    $this->get(route('library.file', $this->attachment))->assertRedirect(route('login'));
});

test('registration creates an account without library access', function () {
    Volt::test('auth.register')
        ->set('name', 'Sara')
        ->set('email', 'sara@example.com')
        ->set('password', 'Secret-pass1')
        ->set('password_confirmation', 'Secret-pass1')
        ->call('register')
        ->assertHasErrors('terms')
        ->set('terms', true)
        ->call('register')
        ->assertHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $user = User::where('email', 'sara@example.com')->firstOrFail();
    expect(Auth::guard('user')->user()?->is($user))->toBeTrue()
        ->and($user->roles)->toBeEmpty();
});

test('users can log in and are throttled after repeated failures', function () {
    $user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'Secret-pass1']);

    foreach (range(1, 5) as $i) {
        Volt::test('auth.login')->set('email', 'sara@example.com')->set('password', 'wrong')->call('login')->assertHasErrors('email');
    }
    Volt::test('auth.login')->set('email', 'sara@example.com')->set('password', 'Secret-pass1')->call('login')
        ->assertHasErrors('email');
    expect(Auth::guard('user')->check())->toBeFalse();
});

test('users can log in with valid credentials', function () {
    User::factory()->create(['email' => 'sara@example.com', 'password' => 'Secret-pass1']);

    Volt::test('auth.login')->set('email', 'sara@example.com')->set('password', 'Secret-pass1')->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));
    expect(Auth::guard('user')->check())->toBeTrue();
});

test('admins grant staff access and limits from the users page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(superAdmin(), 'admin');
    $user = User::factory()->create();

    Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
        ->fillForm(['roles' => [Role::findByName('staff', 'user')->id], 'accessibleUnits' => [$this->research->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    $user->refresh();
    expect($user->hasRole('staff'))->toBeTrue()
        ->and($user->accessibleUnits()->pluck('units.id')->all())->toBe([$this->research->id])
        ->and(Permission::where('guard_name', 'user')->count())->toBe(2);
});

test('the dashboard needs a library login', function () {
    foreach (['dashboard', 'dashboard.saved', 'dashboard.history', 'dashboard.profile'] as $route) {
        $this->get(route($route))->assertRedirect(route('login'));
    }
});

test('guests are asked to log in when saving a letter', function () {
    Volt::test('library.index')->call('toggleSave', $this->letter->id)->assertDispatched('show-toast');
    expect(DB::table('correspondence_user')->count())->toBe(0);
});

test('users save letters, and searches and views show on their dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'user');

    Volt::test('library.index')
        ->call('toggleSave', $this->letter->id)
        ->set('search', 'Boa')
        ->set('search', 'Board');
    $this->get(route('letters.show', $this->other))->assertOk();

    expect($user->savedLetters()->pluck('correspondences.id')->all())->toBe([$this->letter->id])
        ->and($user->viewedLetters()->pluck('correspondences.id')->all())->toBe([$this->other->id])
        ->and($user->searchHistories()->pluck('term')->all())->toBe(['Board']);

    $this->get(route('dashboard'))->assertOk()->assertSee('Board meeting')->assertSee('Bank transfer');
    $this->get(route('dashboard.history'))->assertOk()->assertSee('Board');

    Volt::test('library.index')->call('toggleSave', $this->letter->id);
    expect($user->savedLetters()->count())->toBe(0);
});

test('the public pages show English text in English and fall back to Arabic', function () {
    $this->letter->update(['subject' => 'اجتماع المجلس', 'subject_en' => 'Board meeting EN']);

    session(['locale' => 'en']);
    $this->get(route('letters.show', $this->letter))->assertSee('Board meeting EN')->assertDontSee('اجتماع المجلس');
    $this->get(route('letters.show', $this->other))->assertSee('Bank transfer');

    session(['locale' => 'ar']);
    $this->get(route('letters.show', $this->letter))->assertSee('اجتماع المجلس');
});
