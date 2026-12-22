<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Unit extends Model
{
    protected $fillable = ['legacy_id', 'name', 'notes'];

    public function correspondences(): BelongsToMany
    {
        return $this->belongsToMany(Correspondence::class);
    }
}
