<?php

use App\Filament\Resources\Admins\Pages\EditAdmin;
use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Models\Admin;
use App\Models\Correspondence;
use App\Models\GeneralCategory;
use App\Models\Unit;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

/** An admin who may view and edit letters, limited as given. */
function limitedAdmin(array $units = [], array $categories = []): Admin
{
    test()->artisan('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin']);
    $role = Role::findOrCreate('clerk', 'admin');
    $role->syncPermissions(Permission::whereIn('name', ['ViewAny:Correspondence', 'View:Correspondence', 'Update:Correspondence'])->get());

    $admin = Admin::factory()->create();
    $admin->assignRole($role);
    $admin->accessibleUnits()->sync(collect($units)->pluck('id'));
    $admin->accessibleCategories()->sync(collect($categories)->pluck('id'));

    return $admin;
}

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('local');

    $this->finance = Unit::create(['name' => 'Finance']);
    $this->research = Unit::create(['name' => 'Research']);
    $this->contracts = GeneralCategory::create(['name' => 'Contracts']);
    $this->meetings = GeneralCategory::create(['name' => 'Meetings']);

    $this->financeContract = Correspondence::create(['code' => 'F1', 'subject' => 'Finance contract', 'general_category_id' => $this->contracts->id]);
    $this->financeContract->units()->attach($this->finance);
    $this->financeMeeting = Correspondence::create(['code' => 'F2', 'subject' => 'Finance meeting', 'general_category_id' => $this->meetings->id]);
    $this->financeMeeting->units()->attach($this->finance);
    $this->research1 = Correspondence::create(['code' => 'R1', 'subject' => 'Research letter', 'general_category_id' => $this->contracts->id, 'parent_id' => $this->financeMeeting->id]);
    $this->research1->units()->attach($this->research);
});

test('an admin without limits sees every letter', function () {
    $this->actingAs(limitedAdmin(), 'admin');

    Livewire::test(ListCorrespondences::class)
        ->assertCanSeeTableRecords([$this->financeContract, $this->financeMeeting, $this->research1]);
});

test('a unit limit hides letters of other units', function () {
    $this->actingAs(limitedAdmin(units: [$this->finance]), 'admin');

    Livewire::test(ListCorrespondences::class)
        ->assertCanSeeTableRecords([$this->financeContract, $this->financeMeeting])
        ->assertCanNotSeeTableRecords([$this->research1]);
});

test('unit and category limits combine', function () {
    $this->actingAs(limitedAdmin(units: [$this->finance], categories: [$this->contracts]), 'admin');

    Livewire::test(ListCorrespondences::class)
        ->assertCanSeeTableRecords([$this->financeContract])
        ->assertCanNotSeeTableRecords([$this->financeMeeting, $this->research1]);
});

test('letters outside the limits cannot be opened, edited or downloaded', function () {
    $admin = limitedAdmin(units: [$this->finance]);
    $attachment = $this->research1->attachments()->create(['name' => 'r.pdf', 'file_status' => 'ok']);
    $attachment->addMediaFromString('x')->usingFileName('r.pdf')->toMediaCollection('file');

    $this->actingAs($admin, 'admin');
    $this->get(CorrespondenceResource::getUrl('view', ['record' => $this->research1]))->assertNotFound();
    $this->get(CorrespondenceResource::getUrl('edit', ['record' => $this->research1]))->assertNotFound();
    $this->get(route('attachments.file', $attachment))->assertForbidden();

    expect($admin->can('view', $this->research1))->toBeFalse()
        ->and($admin->can('view', $this->financeContract))->toBeTrue();
});

test('the thread hides replies outside the limits', function () {
    $this->actingAs(limitedAdmin(units: [$this->finance]), 'admin')
        ->get(CorrespondenceResource::getUrl('view', ['record' => $this->financeMeeting]))
        ->assertOk()
        ->assertDontSee('Research letter');
});

test('super admins set limits on other admins and the change is logged', function () {
    $this->actingAs(superAdmin(), 'admin');
    $clerk = limitedAdmin();

    Livewire::test(EditAdmin::class, ['record' => $clerk->getRouteKey()])
        ->fillForm(['accessibleUnits' => [$this->finance->id], 'accessibleCategories' => [$this->contracts->id]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($clerk->accessibleUnits()->pluck('units.id')->all())->toBe([$this->finance->id])
        ->and($clerk->accessibleCategories()->pluck('general_categories.id')->all())->toBe([$this->contracts->id])
        ->and(Activity::where('description', 'Admin accessibleUnits Updated')->exists())->toBeTrue();
});

test('admins cannot change their own limits', function () {
    $admin = superAdmin();
    $this->actingAs($admin, 'admin');

    Livewire::test(EditAdmin::class, ['record' => $admin->getRouteKey()])
        ->assertFormFieldIsHidden('accessibleUnits')
        ->assertFormFieldIsHidden('accessibleCategories');
});
