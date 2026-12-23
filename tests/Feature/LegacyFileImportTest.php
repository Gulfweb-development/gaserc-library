<?php

use App\Models\Correspondence;
use App\Models\CorrespondenceAttachment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->uploads = storage_path('framework/testing/legacy-uploads');
    File::ensureDirectoryExists($this->uploads);
    File::put($this->uploads.'/Scan.PDF', 'scan bytes');
    File::put($this->uploads.'/913.jpg', 'jpg bytes');

    $letter = Correspondence::create(['code' => '913', 'subject' => 'Letter']);
    $other = Correspondence::create(['code' => '914', 'subject' => 'Other letter']);

    // Legacy row holding its file in the database.
    DB::table('correspondence')->insert(['ID' => 1, 'Code' => '1', 'Subject' => 's']);
    DB::table('correspondence_attachements')->insert(['ID' => 99, 'Name' => 'inline.txt', 'Attachement_File' => 'blob bytes', 'Correspondence_ID' => 1]);

    $this->shared1 = $letter->attachments()->create(['name' => 'scan.pdf']);
    $this->shared2 = $other->attachments()->create(['name' => 'Scan.pdf']);
    $this->jpg = $letter->attachments()->create(['name' => '913.jpg']);
    $this->missing = $letter->attachments()->create(['name' => 'gone.pdf']);
    $this->blob = $letter->attachments()->create(['name' => 'inline.txt', 'legacy_id' => 99]);
});

afterEach(fn () => File::deleteDirectory($this->uploads));

it('attaches files, shares same-name files and flags missing ones', function () {
    $this->artisan('legacy:import-files', ['path' => $this->uploads])->assertSuccessful();

    foreach ([$this->shared1, $this->shared2, $this->jpg, $this->blob] as $attachment) {
        $attachment->refresh();
        expect($attachment->file_status)->toBe(CorrespondenceAttachment::STATUS_OK)
            ->and($attachment->getFirstMedia('file')->disk)->toBe('local');
    }

    expect(file_get_contents($this->shared2->getFirstMediaPath('file')))->toBe('scan bytes')
        ->and(file_get_contents($this->blob->getFirstMediaPath('file')))->toBe('blob bytes')
        ->and($this->missing->refresh()->file_status)->toBe(CorrespondenceAttachment::STATUS_MISSING)
        ->and($this->missing->getFirstMedia('file'))->toBeNull()
        // Originals are left in place.
        ->and($this->uploads.'/Scan.PDF')->toBeFile();
});

it('is safe to re-run', function () {
    $this->artisan('legacy:import-files', ['path' => $this->uploads])->assertSuccessful();
    $this->artisan('legacy:import-files', ['path' => $this->uploads])->assertSuccessful();

    expect(DB::table('media')->count())->toBe(4);
});

it('rejects a folder that does not exist', function () {
    $this->artisan('legacy:import-files', ['path' => $this->uploads.'/nope'])->assertFailed();
});
