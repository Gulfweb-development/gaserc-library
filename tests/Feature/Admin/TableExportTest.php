<?php

use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Filament\Resources\Lookups\Pages\ManageGeneralCategories;
use App\Filament\Tables\TableExport;
use App\Models\Admin;
use App\Models\Correspondence;
use App\Models\GeneralCategory;
use App\Models\Unit;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->category = GeneralCategory::create(['name' => 'مجلس الامناء', 'name_en' => 'Board of Trustees']);
    $this->letter = Correspondence::create(['code' => '913', 'subject' => 'اجتماع المجلس', 'general_category_id' => $this->category->id, 'message_date' => '2024-01-05']);
    $this->other = Correspondence::create(['code' => '914', 'subject' => 'Invoice']);
});

test('lookup names follow the UI language and fall back to Arabic', function () {
    app()->setLocale('en');
    expect($this->category->label)->toBe('Board of Trustees')
        ->and(GeneralCategory::create(['name' => 'تهنئة'])->label)->toBe('تهنئة');

    app()->setLocale('ar');
    expect($this->category->label)->toBe('مجلس الامناء');
});

test('the export uses the filtered table rows and visible columns', function () {
    $this->actingAs(superAdmin(), 'admin');
    app()->setLocale('en');

    $page = Livewire::test(ListCorrespondences::class)->searchTable('913')->instance();
    [$headings, $rows] = TableExport::data($page);

    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toContain('913', 'اجتماع المجلس', '2024-01-05', 'Board of Trustees')
        ->and($headings)->toContain('Code', 'Subject (ar)');
});

test('excel and pdf exports download', function (string $action, string $extension) {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(ListCorrespondences::class)
        ->callAction(TestAction::make($action)->table())
        ->assertFileDownloaded(contentType: null)
        ->assertHasNoErrors();
})->with([['exportExcel', 'xlsx'], ['exportPdf', 'pdf']]);

test('exports respect the admin unit limits', function () {
    $this->artisan('shield:generate', ['--all' => true, '--option' => 'permissions', '--panel' => 'admin']);
    $role = Role::findOrCreate('clerk', 'admin');
    $role->syncPermissions(Permission::whereIn('name', ['ViewAny:Correspondence', 'View:Correspondence'])->get());
    $unit = Unit::create(['name' => 'Research']);
    $this->letter->units()->attach($unit);
    $admin = Admin::factory()->create();
    $admin->assignRole($role);
    $admin->accessibleUnits()->sync([$unit->id]);
    $this->actingAs($admin, 'admin');

    [, $rows] = TableExport::data(Livewire::test(ListCorrespondences::class)->instance());

    expect($rows->pluck(0)->all())->toBe(['913']);
});

test('lookup tables filter by use, and save names and descriptions in both languages', function () {
    $this->actingAs(superAdmin(), 'admin');
    $unused = GeneralCategory::create(['name' => 'غير مستخدم']);

    Livewire::test(ManageGeneralCategories::class)
        ->filterTable('in_use', true)
        ->assertCanSeeTableRecords([$this->category])
        ->assertCanNotSeeTableRecords([$unused]);

    Livewire::test(ManageGeneralCategories::class)
        ->callAction(TestAction::make('create')->table(), data: ['name' => 'شكر', 'name_en' => 'Thanks', 'notes' => 'خطابات الشكر', 'notes_en' => 'Thank-you letters'])
        ->assertHasNoFormErrors();

    expect(GeneralCategory::where('name', 'شكر')->first()->only('name_en', 'notes', 'notes_en'))
        ->toBe(['name_en' => 'Thanks', 'notes' => 'خطابات الشكر', 'notes_en' => 'Thank-you letters']);
});

test('pdf export refuses tables over the row limit', function () {
    $this->actingAs(superAdmin(), 'admin');
    DB::table('correspondences')->insert(collect(range(1, TableExport::PDF_MAX_ROWS))
        ->map(fn ($i) => ['code' => "bulk-$i", 'subject' => 's', 'created_at' => now(), 'updated_at' => now()])->all());

    Livewire::test(ListCorrespondences::class)
        ->callAction(TestAction::make('exportPdf')->table())
        ->assertNotified(__('Too many rows for PDF'))
        ->assertNoFileDownloaded();
});
