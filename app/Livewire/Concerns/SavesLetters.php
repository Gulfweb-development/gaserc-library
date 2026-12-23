<?php

namespace App\Livewire\Concerns;

use App\Models\Correspondence;
use Livewire\Attributes\Computed;

/** Bookmark toggle shared by the listing, letter and dashboard pages. Guests get a toast with a login link. */
trait SavesLetters
{
    /** @return array<int, true> ids of the current user's saved letters */
    #[Computed]
    public function savedIds(): array
    {
        $user = auth('user')->user();

        return $user ? array_fill_keys($user->savedLetters()->pluck('correspondences.id')->all(), true) : [];
    }

    public function toggleSave(int $id): void
    {
        $user = auth('user')->user();
        if (! $user) {
            $this->dispatch('show-toast', message: __('Log in to save letters'), link: route('login'), label: __('Log in'));

            return;
        }

        $saved = isset($this->savedIds[$id]);
        $user->markLetter(Correspondence::findOrFail($id), 'saved_at', ! $saved);
        unset($this->savedIds);

        $this->dispatch('show-toast', message: $saved ? __('Letter removed from saved') : __('Letter saved to your dashboard'));
    }
}
