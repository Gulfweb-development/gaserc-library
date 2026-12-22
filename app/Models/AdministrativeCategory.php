<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdministrativeCategory extends Model
{
    protected $fillable = ['legacy_id', 'name', 'notes'];

    public function correspondences(): HasMany
    {
        return $this->hasMany(Correspondence::class);
    }
}
