<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\GeneralCategory;
use Illuminate\Auth\Access\HandlesAuthorization;

class GeneralCategoryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GeneralCategory');
    }

    public function view(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('View:GeneralCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GeneralCategory');
    }

    public function update(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('Update:GeneralCategory');
    }

    public function delete(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('Delete:GeneralCategory');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:GeneralCategory');
    }

    public function restore(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('Restore:GeneralCategory');
    }

    public function forceDelete(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('ForceDelete:GeneralCategory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GeneralCategory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GeneralCategory');
    }

    public function replicate(AuthUser $authUser, GeneralCategory $generalCategory): bool
    {
        return $authUser->can('Replicate:GeneralCategory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GeneralCategory');
    }

}