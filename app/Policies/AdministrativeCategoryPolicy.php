<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AdministrativeCategory;
use Illuminate\Auth\Access\HandlesAuthorization;

class AdministrativeCategoryPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AdministrativeCategory');
    }

    public function view(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('View:AdministrativeCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AdministrativeCategory');
    }

    public function update(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('Update:AdministrativeCategory');
    }

    public function delete(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('Delete:AdministrativeCategory');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AdministrativeCategory');
    }

    public function restore(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('Restore:AdministrativeCategory');
    }

    public function forceDelete(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('ForceDelete:AdministrativeCategory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AdministrativeCategory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AdministrativeCategory');
    }

    public function replicate(AuthUser $authUser, AdministrativeCategory $administrativeCategory): bool
    {
        return $authUser->can('Replicate:AdministrativeCategory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AdministrativeCategory');
    }

}