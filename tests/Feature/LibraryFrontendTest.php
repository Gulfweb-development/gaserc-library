<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Correspondence;
use App\Models\MessageType;
use App\Models\Unit;
use App\Models\User;
use App\Settings\ContactSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Livewire\Volt\Volt;

uses(RefreshDatabase::class);

function staff(array $units = [], bool $download = true): User
{
    $user = User::factory()->create(['access' => $units ? User::ACCESS_UNITS : User::ACCESS_FULL, 'can_download' => $download]);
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

test('anyone can filter the list by unit and see a letter\'s units', function () {
    Volt::test('library.index')
        ->set('unit', $this->finance->id)
        ->assertSee('Bank transfer')
        ->assertDontSee('Board meeting');

    $this->get(route('letters.show', $this->letter))->assertSee('Research');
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

test('details permission without download permission can view files but not download them', function () {
    $this->attachment->getFirstMedia('file')->update(['mime_type' => 'application/pdf']);
    $this->actingAs(staff(download: false), 'user');

    $this->get(route('letters.show', $this->letter))
        ->assertSee('Ministry of Education')
        ->assertSee(route('library.file', $this->attachment))
        ->assertDontSee(route('library.file', [$this->attachment, 'download' => 1]))
        ->assertSee('#view=FitH&amp;toolbar=0', false);
    $this->get(route('library.file', $this->attachment))->assertOk()->assertHeader('Content-Disposition', 'inline; filename=minutes.pdf');
    $this->get(route('library.file', [$this->attachment, 'download' => 1]))->assertForbidden();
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

test('disabled users cannot log in and are signed out', function () {
    $user = User::factory()->create(['email' => 'sara@example.com', 'password' => 'Secret-pass1', 'is_active' => false]);

    Volt::test('auth.login')->set('email', 'sara@example.com')->set('password', 'Secret-pass1')->call('login')
        ->assertHasErrors('email');
    expect(Auth::guard('user')->check())->toBeFalse();

    $this->actingAs($user, 'user')->get(route('dashboard'))->assertRedirect(route('login'));
    expect(Auth::guard('user')->check())->toBeFalse();
});

test('users can log in with valid credentials', function () {
    User::factory()->create(['email' => 'sara@example.com', 'password' => 'Secret-pass1']);

    Volt::test('auth.login')->set('email', 'sara@example.com')->set('password', 'Secret-pass1')->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));
    expect(Auth::guard('user')->check())->toBeTrue();
});

test('admins set the access level and units from the users page', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(superAdmin(), 'admin');
    $user = User::factory()->create();
    $edit = fn () => Livewire::test(EditUser::class, ['record' => $user->getRouteKey()]);

    $edit()->fillForm(['access' => User::ACCESS_UNITS, 'unit_ids' => []])->call('save')->assertHasFormErrors(['unit_ids']);
    $edit()->fillForm(['access' => User::ACCESS_UNITS, 'unit_ids' => [$this->research->id], 'can_download' => true])
        ->call('save')->assertHasNoFormErrors();

    $user->refresh();
    expect($user->access)->toBe(User::ACCESS_UNITS)->and($user->can_download)->toBeTrue()
        ->and($user->accessibleUnits()->pluck('units.id')->all())->toBe([$this->research->id]);

    // Another level drops the stale unit limit.
    $edit()->fillForm(['access' => User::ACCESS_FULL])->call('save')->assertHasNoFormErrors();
    expect($user->fresh()->accessibleUnits()->count())->toBe(0);
});

test('unit-limited users can narrow the list to their units', function () {
    $this->actingAs(staff(units: [$this->finance]), 'user');

    Volt::test('library.index')
        ->assertSee('Board meeting')
        ->set('mine', '1')
        ->assertSee('Bank transfer')
        ->assertDontSee('Board meeting');
});

test('the footer shows the contact settings in the page language', function () {
    $this->get(route('home'))->assertSee('Shamiya, Kuwait')->assertSee('tel:+96524830428', false)->assertSee('8:00 am – 2:00 pm');

    app(ContactSettings::class)->fill([
        'address_en' => "1 Test Road\nKuwait City",
        'phones' => '+965 1111 2222',
        'hours_en' => null,
        'hours_ar' => null,
    ])->save();

    $this->get(route('home'))
        ->assertSee('1 Test Road<br>', false)
        ->assertSee('tel:+96511112222', false)
        ->assertDontSee('24830428')
        ->assertDontSee(__('Library work hours'));
});

test('pages are titled "page | site" with the default favicon', function () {
    $site = setting('general.website_name') ?: config('app.name');

    $this->get(route('home'))->assertSee("<title>{$site}</title>", false)->assertSee('images/brand/favicon.png');
    $this->get(route('login'))->assertSee('<title>'.__('Log in')." | {$site}</title>", false);
    $this->get(route('letters.show', $this->letter))->assertSee("<title>913 · Board meeting | {$site}</title>", false);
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
