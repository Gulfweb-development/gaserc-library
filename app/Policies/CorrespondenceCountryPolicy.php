<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CorrespondenceCountry;
use Illuminate\Auth\Access\HandlesAuthorization;

class CorrespondenceCountryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CorrespondenceCountry');
    }

    public function view(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('View:CorrespondenceCountry');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CorrespondenceCountry');
    }

    public function update(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('Update:CorrespondenceCountry');
    }

    public function delete(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('Delete:CorrespondenceCountry');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CorrespondenceCountry');
    }

    public function restore(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('Restore:CorrespondenceCountry');
    }

    public function forceDelete(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('ForceDelete:CorrespondenceCountry');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CorrespondenceCountry');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CorrespondenceCountry');
    }

    public function replicate(AuthUser $authUser, CorrespondenceCountry $correspondenceCountry): bool
    {
        return $authUser->can('Replicate:CorrespondenceCountry');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CorrespondenceCountry');
    }

}