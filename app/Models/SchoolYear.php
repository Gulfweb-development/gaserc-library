<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// Legacy name: "Tournament" (دورة), values like "2023-2024".
class SchoolYear extends Model
{
    protected $fillable = ['legacy_id', 'name', 'notes'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function correspondences(): HasMany
    {
        return $this->hasMany(Correspondence::class);
    }
}
