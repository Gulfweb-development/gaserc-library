<?php

namespace App\Console\Commands;

use App\Models\CorrespondenceAttachment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Attaches legacy upload files to imported correspondence attachments (Spatie Media Library, private disk).
 * Resumable: attachments that already have a file are skipped, so it can be stopped and re-run.
 * Legacy stored every file in one flat folder by name, so attachments sharing a name each get a copy of that file.
 */
class ImportLegacyFiles extends Command
{
    protected $signature = 'legacy:import-files {path : Folder holding the legacy Uploads files}';

    protected $description = 'Copy legacy upload files into the media library and flag missing ones (safe to re-run)';

    public function handle(): int
    {
        $path = rtrim($this->argument('path'), '/\\');
        if (! is_dir($path)) {
            $this->error("Not a folder: {$path}");

            return self::FAILURE;
        }

        // Legacy names were matched on a case-insensitive filesystem.
        $files = [];
        foreach (scandir($path) as $file) {
            if (is_file($path.DIRECTORY_SEPARATOR.$file)) {
                $files[mb_strtolower($file)] = $file;
            }
        }

        // A few legacy rows kept the file inside the database instead of on disk.
        $blobIds = DB::table('correspondence_attachements')->whereNotNull('Attachement_File')->pluck('ID')->flip();

        $pending = CorrespondenceAttachment::whereDoesntHave('media');
        $bar = $this->output->createProgressBar($pending->count());
        $counts = array_fill_keys([CorrespondenceAttachment::STATUS_OK, CorrespondenceAttachment::STATUS_MISSING, CorrespondenceAttachment::STATUS_DAMAGED], 0);

        $pending->lazyById(200)->each(function (CorrespondenceAttachment $attachment) use ($path, $files, $blobIds, $bar, &$counts) {
            $status = $this->attach($attachment, $path, $files, $blobIds);
            $attachment->update(['file_status' => $status]);
            $counts[$status]++;
            $bar->advance();
        });

        $bar->finish();
        $this->newLine(2);
        $this->table(['Status', 'Attachments'], collect($counts)->map(fn ($n, $s) => [$s, $n])->values()->all());
        $this->line('Files on disk not used by any attachment: '.$this->unusedFiles($files));

        return self::SUCCESS;
    }

    private function attach(CorrespondenceAttachment $attachment, string $path, array $files, $blobIds): string
    {
        try {
            if ($attachment->legacy_id && isset($blobIds[$attachment->legacy_id])) {
                $blob = DB::table('correspondence_attachements')->where('ID', $attachment->legacy_id)->value('Attachement_File');
                $attachment->addMediaFromString($blob)->usingFileName($attachment->name)->toMediaCollection('file');

                return CorrespondenceAttachment::STATUS_OK;
            }

            $file = $files[mb_strtolower($attachment->name)] ?? null;
            if (! $file) {
                return CorrespondenceAttachment::STATUS_MISSING;
            }

            $attachment->addMedia($path.DIRECTORY_SEPARATOR.$file)->preservingOriginal()->toMediaCollection('file');

            return CorrespondenceAttachment::STATUS_OK;
        } catch (Throwable $e) {
            $this->newLine();
            $this->warn("Attachment {$attachment->id} ({$attachment->name}): {$e->getMessage()}");

            return CorrespondenceAttachment::STATUS_DAMAGED;
        }
    }

    private function unusedFiles(array $files): int
    {
        $used = CorrespondenceAttachment::pluck('name')->map(fn ($n) => mb_strtolower($n))->flip();

        return count(array_diff_key($files, $used->all()));
    }
}
