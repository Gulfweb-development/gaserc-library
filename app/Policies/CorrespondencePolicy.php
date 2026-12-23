<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Correspondence;
use Illuminate\Auth\Access\HandlesAuthorization;

class CorrespondencePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Correspondence');
    }

    public function view(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('View:Correspondence');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Correspondence');
    }

    public function update(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Update:Correspondence');
    }

    public function delete(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Delete:Correspondence');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Correspondence');
    }

    public function restore(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Restore:Correspondence');
    }

    public function forceDelete(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('ForceDelete:Correspondence');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Correspondence');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Correspondence');
    }

    public function replicate(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Replicate:Correspondence');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Correspondence');
    }

}