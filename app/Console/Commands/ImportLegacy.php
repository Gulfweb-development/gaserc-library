<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Copies legacy GASERC correspondence data (MSSQL-era tables) into the new Laravel-convention tables.
 * Re-runnable: rows are matched on legacy_id, so a second run updates instead of duplicating.
 * Imported rows are overwritten by the legacy values on every run.
 */
class ImportLegacy extends Command
{
    protected $signature = 'legacy:import';

    protected $description = 'Import legacy correspondence data into the new tables (safe to re-run)';

    // legacy table => new table (all have ID, Name, optional Notes)
    private const LOOKUPS = [
        'general_category' => 'general_categories',
        'message_type' => 'message_types',
        'tournament' => 'school_years',
        'legacy_countries' => 'correspondence_countries',
        'legacy_units' => 'units',
        'financial_category' => 'financial_categories',
        'administrative_category' => 'administrative_categories',
    ];

    private const CHUNK = 500;

    /** @var array<string, int> */
    private array $warnings = [];

    public function handle(): int
    {
        DB::transaction(function () {
            foreach (self::LOOKUPS as $from => $to) {
                $this->importLookup($from, $to);
            }
            $this->importPrograms();
            $this->importCorrespondences();
            $this->linkParents();
            $this->importAttachments();
        });

        $this->table(['Table', 'Rows'], collect(array_merge(array_values(self::LOOKUPS), ['programs', 'correspondences', 'correspondence_unit', 'correspondence_attachments']))
            ->map(fn ($t) => [$t, DB::table($t)->count()])->all());

        foreach ($this->warnings as $message => $count) {
            $this->warn("{$message}: {$count}");
        }

        return self::SUCCESS;
    }

    private function importLookup(string $from, string $to): void
    {
        $now = now();
        $rows = DB::table($from)->get()->map(fn ($r) => [
            'legacy_id' => $r->ID,
            'name' => $r->Name,
            'notes' => ($r->Notes ?? null) ?: null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table($to)->upsert($rows, ['legacy_id'], ['name', 'notes', 'updated_at']);
    }

    private function importPrograms(): void
    {
        $years = $this->map('school_years');
        $now = now();

        $rows = DB::table('legacy_programs')->get()->map(fn ($r) => [
            'legacy_id' => $r->ID,
            'school_year_id' => $years[$r->Tournament_ID],
            'code' => $r->Code ?: null,
            'name' => $r->Name,
            'notes' => $r->Notes ?: null,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('programs')->upsert($rows, ['legacy_id'], ['school_year_id', 'code', 'name', 'notes', 'updated_at']);
    }

    private function importCorrespondences(): void
    {
        $maps = [
            'message_type_id' => $this->map('message_types'),
            'general_category_id' => $this->map('general_categories'),
            'financial_category_id' => $this->map('financial_categories'),
            'administrative_category_id' => $this->map('administrative_categories'),
            'school_year_id' => $this->map('school_years'),
            'program_id' => $this->map('programs'),
            'correspondence_country_id' => $this->map('correspondence_countries'),
        ];
        $units = $this->map('units');
        $now = now();

        DB::table('correspondence')->orderBy('ID')->chunk(self::CHUNK, function ($chunk) use ($maps, $units, $now) {
            $legacyRefs = [
                'message_type_id' => 'Message_Type_ID',
                'general_category_id' => 'General_Category_ID',
                'financial_category_id' => 'Financial_Category_ID',
                'administrative_category_id' => 'Administrative_Category_ID',
                'school_year_id' => 'Tournament_ID',
                'program_id' => 'Program_ID',
                'correspondence_country_id' => 'Country_ID',
            ];

            $rows = $chunk->map(function ($r) use ($maps, $legacyRefs, $now) {
                $row = [
                    'legacy_id' => $r->ID,
                    'code' => $r->Code,
                    'barcode' => $r->BarCode ?: null,
                    'subject' => $r->Subject,
                    'side' => $r->Side ?: null,
                    'message_date' => $r->Message_Date ? Carbon::parse($r->Message_Date)->toDateString() : null,
                    'parent_code' => $r->Parent_Code ?: null,
                    'created_at' => $r->Create_Date ?? $now,
                    'updated_at' => $now,
                ];
                foreach ($legacyRefs as $column => $legacyColumn) {
                    $row[$column] = $this->resolve($maps[$column], $r->{$legacyColumn}, $column);
                }

                return $row;
            })->all();

            DB::table('correspondences')->upsert($rows, ['legacy_id'], array_keys(array_diff_key($rows[0], ['legacy_id' => 1])));

            // Units: legacy stores a comma list ("-1,5,8") plus an optional single Unit_ID.
            $ids = DB::table('correspondences')->whereIn('legacy_id', $chunk->pluck('ID'))->pluck('id', 'legacy_id');
            DB::table('correspondence_unit')->whereIn('correspondence_id', $ids->values())->delete();

            $pivot = [];
            foreach ($chunk as $r) {
                $legacyUnits = array_filter(array_map('intval', explode(',', (string) $r->Unit)));
                $legacyUnits[] = (int) $r->Unit_ID;
                foreach (array_unique($legacyUnits) as $legacyUnit) {
                    if ($unitId = $this->resolve($units, $legacyUnit, 'unit')) {
                        $pivot[] = ['correspondence_id' => $ids[$r->ID], 'unit_id' => $unitId];
                    }
                }
            }
            DB::table('correspondence_unit')->insert($pivot);
        });
    }

    private function linkParents(): void
    {
        $codes = DB::table('correspondences')->pluck('id', 'code');

        DB::table('correspondences')->whereNotNull('parent_code')->get(['id', 'parent_code'])
            ->each(function ($r) use ($codes) {
                $parentId = $codes[$r->parent_code] ?? null;
                if (! $parentId) {
                    $this->tally('parent_code matches no letter');
                }
                DB::table('correspondences')->where('id', $r->id)->update(['parent_id' => $parentId]);
            });
    }

    private function importAttachments(): void
    {
        $letters = $this->map('correspondences');
        $now = now();

        // Skip the blob column; files are handled separately.
        DB::table('correspondence_attachements')->orderBy('ID')->select('ID', 'Name', 'Correspondence_ID')
            ->chunk(self::CHUNK, function ($chunk) use ($letters, $now) {
                $rows = $chunk->map(fn ($r) => [
                    'legacy_id' => $r->ID,
                    'correspondence_id' => $letters[$r->Correspondence_ID],
                    'name' => $r->Name,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                DB::table('correspondence_attachments')->upsert($rows, ['legacy_id'], ['correspondence_id', 'name', 'updated_at']);
            });
    }

    /** @return array<int, int> legacy_id => id */
    private function map(string $table): array
    {
        return DB::table($table)->whereNotNull('legacy_id')->pluck('id', 'legacy_id')->all();
    }

    /** Legacy uses NULL, 0 or -1 for "none"; an ID with no matching row is dropped and counted. */
    private function resolve(array $map, $legacyId, string $what): ?int
    {
        if ($legacyId === null || (int) $legacyId <= 0) {
            return null;
        }
        if (! isset($map[$legacyId])) {
            $this->tally("unknown legacy {$what}, set to null");

            return null;
        }

        return $map[$legacyId];
    }

    private function tally(string $message): void
    {
        $this->warnings[$message] = ($this->warnings[$message] ?? 0) + 1;
    }
}
