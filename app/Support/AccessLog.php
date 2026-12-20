<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class AccessLog
{
    /**
     * Role and permission changes are pivot writes, so no model event records them.
     *
     * @param  Collection<int, string>  $old
     * @param  Collection<int, string>  $new
     */
    public static function changed(Model $subject, string $what, Collection $old, Collection $new): void
    {
        $old = $old->sort()->values()->all();
        $new = $new->sort()->values()->all();

        if ($old === $new) {
            return;
        }

        activity()
            ->useLog('Access')
            ->event('Updated')
            ->performedOn($subject)
            ->withProperties(['attributes' => [$what => $new], 'old' => [$what => $old]])
            ->log(class_basename($subject)." {$what} Updated");
    }
}
