<?php

namespace App\Http\Controllers;

use App\Models\CorrespondenceAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a private attachment file after a permission check.
 * Opens in the browser by default; ?download=1 forces a download. Uses the attachment's original name.
 */
class AttachmentFileController extends Controller
{
    public function __invoke(Request $request, CorrespondenceAttachment $attachment): BinaryFileResponse
    {
        Gate::authorize('view', $attachment);

        $media = $attachment->getFirstMedia('file');
        abort_unless($media, 404);

        return response()->download(
            $media->getPath(),
            $attachment->name ?: $media->file_name,
            ['Content-Type' => $media->mime_type],
            $request->boolean('download') ? 'attachment' : 'inline',
        );
    }
}
