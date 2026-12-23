<?php

namespace App\Models\Concerns;

use App\Models\Correspondence;
use App\Models\GeneralCategory;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * An account limited to some units and/or general categories sees only letters matching all of its limits.
 * An empty limit list means no limit on that dimension.
 */
trait LimitsCorrespondenceAccess
{
    public function accessibleUnits(): MorphToMany
    {
        return $this->morphToMany(Unit::class, 'accessor', 'unit_access');
    }

    public function accessibleCategories(): MorphToMany
    {
        return $this->morphToMany(GeneralCategory::class, 'accessor', 'general_category_access');
    }

    public function canAccessCorrespondence(Correspondence $correspondence): bool
    {
        return Correspondence::whereKey($correspondence->getKey())->visibleTo($this)->exists();
    }
}
