<?php

use App\Models\Correspondence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    DB::table('tournament')->insert(['ID' => 5, 'Name' => '2019-2020']);
    DB::table('legacy_programs')->insert(['ID' => 21, 'Name' => 'Program A', 'Tournament_ID' => 5]);
    DB::table('message_type')->insert(['ID' => 3, 'Name' => 'صادر', 'Notes' => '']);
    DB::table('general_category')->insert(['ID' => 8, 'Name' => 'Meetings']);
    DB::table('legacy_countries')->insert(['ID' => 2006, 'Name' => 'UAE']);
    DB::table('legacy_units')->insert([['ID' => 5, 'Name' => 'Research'], ['ID' => 8, 'Name' => 'Center']]);

    $letter = ['BarCode' => null, 'Side' => null, 'Unit_ID' => null, 'Parent_Code' => null, 'Program_ID' => null,
        'Country_ID' => null, 'Tournament_ID' => null, 'Message_Type_ID' => 3, 'General_Category_ID' => null,
        'Create_Date' => '2021-12-28 08:12:34', 'Message_Date' => '2021-12-06 00:00:00'];
    DB::table('correspondence')->insert([
        ['ID' => 1, 'Code' => '913', 'Subject' => 'Parent', 'Unit' => '-1,5,8', 'Program_ID' => 21, 'Country_ID' => 2006,
            'Tournament_ID' => 5, 'General_Category_ID' => 8] + $letter,
        ['ID' => 2, 'Code' => '914', 'Subject' => 'Reply', 'Unit' => '-1', 'Unit_ID' => 8, 'Parent_Code' => '913'] + $letter,
        ['ID' => 3, 'Code' => '915', 'Subject' => 'Orphan refs', 'Unit' => '-1,99', 'Program_ID' => -1, 'Parent_Code' => 'nope'] + $letter,
    ]);
    DB::table('correspondence_attachements')->insert(['ID' => 16, 'Name' => '913.jpg', 'Correspondence_ID' => 1]);
});

it('imports legacy correspondence with mapped relations', function () {
    $this->artisan('legacy:import')->assertSuccessful();

    $parent = Correspondence::where('code', '913')->firstOrFail();
    expect($parent->program->name)->toBe('Program A')
        ->and($parent->program->schoolYear->name)->toBe('2019-2020')
        ->and($parent->country->name)->toBe('UAE')
        ->and($parent->generalCategory->name)->toBe('Meetings')
        ->and($parent->messageType->name)->toBe('صادر')
        ->and($parent->units->pluck('name')->sort()->values()->all())->toBe(['Center', 'Research'])
        ->and($parent->attachments->pluck('name')->all())->toBe(['913.jpg'])
        ->and($parent->message_date->toDateString())->toBe('2021-12-06')
        ->and($parent->created_at->toDateTimeString())->toBe('2021-12-28 08:12:34');

    $reply = Correspondence::where('code', '914')->firstOrFail();
    expect($reply->parent_id)->toBe($parent->id)
        ->and($reply->units->pluck('name')->all())->toBe(['Center']);

    // -1 and unknown IDs become null / are dropped; unmatched parent_code is kept as text.
    $orphan = Correspondence::where('code', '915')->firstOrFail();
    expect($orphan->program_id)->toBeNull()
        ->and($orphan->units)->toBeEmpty()
        ->and($orphan->parent_id)->toBeNull()
        ->and($orphan->parent_code)->toBe('nope');
});

it('is safe to re-run', function () {
    $this->artisan('legacy:import')->assertSuccessful();
    DB::table('correspondence')->where('ID', 1)->update(['Subject' => 'Changed']);
    $this->artisan('legacy:import')->assertSuccessful();

    expect(DB::table('correspondences')->count())->toBe(3)
        ->and(DB::table('correspondence_unit')->count())->toBe(3)
        ->and(DB::table('correspondence_attachments')->count())->toBe(1)
        ->and(DB::table('programs')->count())->toBe(1)
        ->and(Correspondence::where('code', '913')->value('subject'))->toBe('Changed');
});
