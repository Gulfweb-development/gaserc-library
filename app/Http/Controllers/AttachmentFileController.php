<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\CorrespondenceAttachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Streams a private attachment file after a permission check.
 * PDFs and images open in the browser by default; ?download=1 forces a download. Uses the attachment's original name.
 */
class AttachmentFileController extends Controller
{
    private const INLINE_TYPES = ['application/pdf', 'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp', 'image/tiff'];

    public function __invoke(Request $request, CorrespondenceAttachment $attachment): BinaryFileResponse
    {
        // Panel admins go through the policy; library users with full details may view in the browser.
        $admin = $request->user() instanceof Admin;
        Gate::authorize($admin ? 'view' : 'readCorrespondence', $admin ? $attachment : $attachment->correspondence);

        $media = $attachment->getFirstMedia('file');
        abort_unless($media && is_file($media->getPath()), 404);

        // Only types that cannot run script open in the browser; HTML, SVG and the rest always download.
        $inline = ! $request->boolean('download') && in_array($media->mime_type, self::INLINE_TYPES, true);

        // Saving the file needs the download permission.
        if (! $admin && ! $inline) {
            Gate::authorize('downloadCorrespondenceFile', $attachment);
        }

        return response()->download(
            $media->getPath(),
            $attachment->name ?: $media->file_name,
            ['Content-Type' => $media->mime_type],
            $inline ? 'inline' : 'attachment',
        );
    }
}
