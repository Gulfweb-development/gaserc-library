<?php

namespace App\Policies;

use App\Models\Correspondence;
use App\Models\CorrespondenceAttachment;
use Illuminate\Foundation\Auth\User as AuthUser;

/** Attachments have no permissions of their own: viewing or changing one follows the letter it belongs to. */
class CorrespondenceAttachmentPolicy
{
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('viewAny', Correspondence::class);
    }

    public function view(AuthUser $authUser, CorrespondenceAttachment $attachment): bool
    {
        return $authUser->can('view', $attachment->correspondence);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Correspondence');
    }

    public function update(AuthUser $authUser, CorrespondenceAttachment $attachment): bool
    {
        return $authUser->can('update', $attachment->correspondence);
    }

    public function delete(AuthUser $authUser, CorrespondenceAttachment $attachment): bool
    {
        return $authUser->can('update', $attachment->correspondence);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('Update:Correspondence');
    }
}
