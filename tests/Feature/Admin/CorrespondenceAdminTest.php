<?php

use App\Filament\Resources\Correspondences\CorrespondenceResource;
use App\Filament\Resources\Correspondences\Pages\CreateCorrespondence;
use App\Filament\Resources\Correspondences\Pages\EditCorrespondence;
use App\Filament\Resources\Correspondences\Pages\ListCorrespondences;
use App\Filament\Resources\Correspondences\RelationManagers\AttachmentsRelationManager;
use App\Filament\Resources\Lookups;
use App\Filament\Resources\Lookups\Pages\ManageGeneralCategories;
use App\Models\Admin;
use App\Models\Correspondence;
use App\Models\CorrespondenceAttachment;
use App\Models\GeneralCategory;
use App\Models\MessageType;
use App\Models\Unit;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Storage::fake('local');

    $this->outgoing = MessageType::create(['name' => 'صادر']);
    $this->letter = Correspondence::create(['code' => '913', 'subject' => 'Board meeting', 'message_type_id' => $this->outgoing->id]);
});

test('super admins can open the correspondence pages', function (string $page) {
    $this->actingAs(superAdmin(), 'admin')
        ->get(CorrespondenceResource::getUrl($page, $page === 'index' || $page === 'create' ? [] : ['record' => $this->letter]))
        ->assertOk();
})->with(['index', 'create', 'view', 'edit']);

test('super admins can open every lookup page', function (string $resource) {
    $this->actingAs(superAdmin(), 'admin')->get($resource::getUrl())->assertOk();
})->with([
    Lookups\GeneralCategoryResource::class,
    Lookups\MessageTypeResource::class,
    Lookups\SchoolYearResource::class,
    Lookups\CorrespondenceCountryResource::class,
    Lookups\UnitResource::class,
    Lookups\FinancialCategoryResource::class,
    Lookups\AdministrativeCategoryResource::class,
    Lookups\ProgramResource::class,
]);

test('admins without a role cannot see correspondence', function () {
    $this->actingAs(Admin::factory()->create(), 'admin')
        ->get(CorrespondenceResource::getUrl())
        ->assertForbidden();
});

test('a letter can be created with units and a parent', function () {
    $this->actingAs(superAdmin(), 'admin');
    $unit = Unit::create(['name' => 'Research']);

    Livewire::test(CreateCorrespondence::class)
        ->fillForm([
            'code' => '914',
            'subject' => 'Reply',
            'message_type_id' => $this->outgoing->id,
            'units' => [$unit->id],
            'parent_id' => $this->letter->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $reply = Correspondence::where('code', '914')->firstOrFail();
    expect($reply->parent->is($this->letter))->toBeTrue()
        ->and($reply->units->pluck('id')->all())->toBe([$unit->id]);
});

test('letter codes must be unique', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(CreateCorrespondence::class)
        ->fillForm(['code' => '913', 'subject' => 'Dup', 'message_type_id' => $this->outgoing->id])
        ->call('create')
        ->assertHasFormErrors(['code' => 'unique']);
});

test('the list searches subjects and filters missing files', function () {
    $this->actingAs(superAdmin(), 'admin');
    $other = Correspondence::create(['code' => '915', 'subject' => 'Invoice', 'message_type_id' => $this->outgoing->id]);
    $other->attachments()->create(['name' => 'gone.pdf', 'file_status' => CorrespondenceAttachment::STATUS_MISSING]);

    Livewire::test(ListCorrespondences::class)
        ->searchTable('Board')
        ->assertCanSeeTableRecords([$this->letter])
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(ListCorrespondences::class)
        ->filterTable('missing_files', true)
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$this->letter]);
});

test('an uploaded attachment is stored privately and marked ok', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(AttachmentsRelationManager::class, ['ownerRecord' => $this->letter, 'pageClass' => EditCorrespondence::class])
        ->callAction(TestAction::make('create')->table(), data: [
            'file' => UploadedFile::fake()->create('scan.pdf', 20, 'application/pdf'),
        ])
        ->assertHasNoFormErrors();

    $attachment = $this->letter->attachments()->firstOrFail();
    expect($attachment->file_status)->toBe(CorrespondenceAttachment::STATUS_OK)
        ->and($attachment->name)->toBe('scan.pdf')
        ->and($attachment->getFirstMedia('file')->disk)->toBe('local');
});

test('lookups in use cannot be deleted', function () {
    $this->actingAs(superAdmin(), 'admin');
    $used = GeneralCategory::create(['name' => 'Used']);
    $unused = GeneralCategory::create(['name' => 'Unused']);
    $this->letter->update(['general_category_id' => $used->id]);

    Livewire::test(ManageGeneralCategories::class)
        ->assertActionHidden(TestAction::make('delete')->table($used))
        ->assertActionVisible(TestAction::make('delete')->table($unused));
});

describe('attachment file route', function () {
    beforeEach(function () {
        $this->attachment = $this->letter->attachments()->create(['name' => 'تقرير.pdf', 'file_status' => 'ok']);
        $this->attachment->addMediaFromString("%PDF-1.4\npdf bytes")->usingFileName('report.pdf')->toMediaCollection('file');
    });

    test('streams the file with its original name to permitted admins', function () {
        $response = $this->actingAs(superAdmin(), 'admin')->get(route('attachments.file', [$this->attachment, 'download' => 1]));

        $response->assertOk();
        expect($response->headers->get('content-disposition'))->toStartWith('attachment')
            ->toContain("filename*=utf-8''".rawurlencode('تقرير.pdf'))
            ->and($response->streamedContent())->toBe("%PDF-1.4\npdf bytes");
    });

    test('opens inline by default', function () {
        $response = $this->actingAs(superAdmin(), 'admin')->get(route('attachments.file', $this->attachment));

        $response->assertOk();
        expect($response->headers->get('content-disposition'))->toStartWith('inline');
    });

    test('always downloads files that could run script', function () {
        $html = $this->letter->attachments()->create(['name' => 'page.html', 'file_status' => 'ok']);
        $html->addMediaFromString('<html><script>alert(1)</script></html>')->usingFileName('page.html')->toMediaCollection('file');

        $response = $this->actingAs(superAdmin(), 'admin')->get(route('attachments.file', $html));

        $response->assertOk();
        expect($response->headers->get('content-disposition'))->toStartWith('attachment');
    });

    test('forbids admins without permission', function () {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('attachments.file', $this->attachment))
            ->assertForbidden();
    });

    test('sends guests to the login page', function () {
        $this->get(route('attachments.file', $this->attachment))->assertRedirect(route('filament.admin.auth.login'));
    });

    test('returns 404 when the attachment has no file', function () {
        $missing = $this->letter->attachments()->create(['name' => 'gone.pdf', 'file_status' => 'missing']);

        $this->actingAs(superAdmin(), 'admin')->get(route('attachments.file', $missing))->assertNotFound();
    });
});

test('a letter and its attachment save Arabic and English fields', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(CreateCorrespondence::class)
        ->fillForm([
            'code' => '920', 'message_type_id' => $this->outgoing->id,
            'subject' => 'اجتماع المجلس', 'subject_en' => 'Board meeting',
            'side' => 'وزارة التربية', 'side_en' => 'Ministry of Education',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $letter = Correspondence::where('code', '920')->firstOrFail();
    expect($letter->only('subject_en', 'side_en'))->toBe(['subject_en' => 'Board meeting', 'side_en' => 'Ministry of Education']);

    Livewire::test(AttachmentsRelationManager::class, ['ownerRecord' => $letter, 'pageClass' => EditCorrespondence::class])
        ->callAction(TestAction::make('create')->table(), data: [
            'file' => UploadedFile::fake()->create('minutes.pdf', 20, 'application/pdf'),
            'name' => 'محضر.pdf', 'name_en' => 'Minutes.pdf',
        ])
        ->assertHasNoFormErrors();

    expect($letter->attachments()->first()->only('name', 'name_en'))->toBe(['name' => 'محضر.pdf', 'name_en' => 'Minutes.pdf']);
});

test('attachments over the old 12MB Livewire limit upload', function () {
    $this->actingAs(superAdmin(), 'admin');

    Livewire::test(AttachmentsRelationManager::class, ['ownerRecord' => $this->letter, 'pageClass' => EditCorrespondence::class])
        ->callAction(TestAction::make('create')->table(), data: [
            'file' => UploadedFile::fake()->create('big-scan.pdf', 20 * 1024, 'application/pdf'),
        ])
        ->assertHasNoFormErrors();

    // The fake reports 20MB to validation (the stored file itself is empty).
    expect($this->letter->attachments()->first()->file_status)->toBe(CorrespondenceAttachment::STATUS_OK);
});

test('lookup counts link to their letters', function (string $resource, Closure $link) {
    $this->actingAs(superAdmin(), 'admin');
    $other = Correspondence::create(['code' => '999', 'subject' => 'Unrelated letter', 'message_type_id' => $this->outgoing->id]);
    $link($this->letter);

    preg_match('/href="([^"]*filters[^"]*)"/', $this->get($resource::getUrl())->getContent(), $match);
    expect($match)->not->toBeEmpty();

    $this->get(html_entity_decode($match[1]))
        ->assertOk()
        ->assertSee('Board meeting')
        ->assertDontSee('Unrelated letter');
})->with([
    'general category' => [Lookups\GeneralCategoryResource::class, fn ($letter) => $letter->update(['general_category_id' => GeneralCategory::create(['name' => 'Meetings'])->id])],
    'unit' => [Lookups\UnitResource::class, fn ($letter) => $letter->units()->attach(Unit::create(['name' => 'Research']))],
]);
