<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Unit extends Model
{
    use HasLocalizedName;

    protected $fillable = ['legacy_id', 'name', 'name_en', 'notes', 'notes_en'];

    public function correspondences(): BelongsToMany
    {
        return $this->belongsToMany(Correspondence::class);
    }
}
