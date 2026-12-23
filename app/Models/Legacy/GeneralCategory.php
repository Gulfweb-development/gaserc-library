<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GeneralCategory extends Model
{
    protected $table = 'general_category';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
        'Notes',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
        ];
    }

    public function archives(): HasMany
    {
        return $this->hasMany(Archive::class, 'General_Category_ID', 'ID');
    }

    public function correspondences(): HasMany
    {
        return $this->hasMany(Correspondence::class, 'General_Category_ID', 'ID');
    }
}
