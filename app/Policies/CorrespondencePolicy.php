<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Correspondence;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class CorrespondencePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Correspondence');
    }

    public function view(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('View:Correspondence') && $this->withinLimits($authUser, $correspondence);
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Correspondence');
    }

    public function update(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Update:Correspondence') && $this->withinLimits($authUser, $correspondence);
    }

    public function delete(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Delete:Correspondence') && $this->withinLimits($authUser, $correspondence);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Correspondence');
    }

    public function restore(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('Restore:Correspondence') && $this->withinLimits($authUser, $correspondence);
    }

    public function forceDelete(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return $authUser->can('ForceDelete:Correspondence') && $this->withinLimits($authUser, $correspondence);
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
        return $authUser->can('Replicate:Correspondence') && $this->withinLimits($authUser, $correspondence);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Correspondence');
    }

    /** Per-account unit/category limits (see LimitsCorrespondenceAccess). */
    private function withinLimits(AuthUser $authUser, Correspondence $correspondence): bool
    {
        return ! method_exists($authUser, 'canAccessCorrespondence') || $authUser->canAccessCorrespondence($correspondence);
    }
}
