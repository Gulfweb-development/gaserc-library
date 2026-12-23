<?php

namespace App\Http\Controllers;

use App\Models\Correspondence;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

/**
 * Bundles a letter's attachment files into one ZIP download (panel admins).
 */
class CorrespondenceZipController extends Controller
{
    public function __invoke(Correspondence $correspondence): BinaryFileResponse
    {
        Gate::authorize('view', $correspondence);

        $path = tempnam(sys_get_temp_dir(), 'zip');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        $used = [];
        foreach ($correspondence->attachments as $attachment) {
            $media = $attachment->getFirstMedia('file');
            if (! $media || ! is_file($media->getPath()) || Gate::denies('view', $attachment)) {
                continue;
            }
            // Keep the extension and avoid duplicate names inside the archive.
            $name = $attachment->name ?: $media->file_name;
            if (! pathinfo($name, PATHINFO_EXTENSION)) {
                $name .= '.'.pathinfo($media->file_name, PATHINFO_EXTENSION);
            }
            $base = $name;
            for ($i = 2; isset($used[mb_strtolower($name)]); $i++) {
                $name = pathinfo($base, PATHINFO_FILENAME)." ($i).".pathinfo($base, PATHINFO_EXTENSION);
            }
            $used[mb_strtolower($name)] = true;
            $zip->addFile($media->getPath(), $name);
        }

        abort_if($zip->numFiles === 0, 404);
        $zip->close();

        return response()->download($path, $correspondence->code.'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend();
    }
}
