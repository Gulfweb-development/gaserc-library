<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MessageType;
use Illuminate\Auth\Access\HandlesAuthorization;

class MessageTypePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MessageType');
    }

    public function view(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('View:MessageType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MessageType');
    }

    public function update(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('Update:MessageType');
    }

    public function delete(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('Delete:MessageType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MessageType');
    }

    public function restore(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('Restore:MessageType');
    }

    public function forceDelete(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('ForceDelete:MessageType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MessageType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MessageType');
    }

    public function replicate(AuthUser $authUser, MessageType $messageType): bool
    {
        return $authUser->can('Replicate:MessageType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MessageType');
    }

}