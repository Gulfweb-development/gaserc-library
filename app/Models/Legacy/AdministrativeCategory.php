<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdministrativeCategory extends Model
{
    protected $table = 'administrative_category';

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

    public function correspondences(): HasMany
    {
        return $this->hasMany(Correspondence::class, 'Administrative_Category_ID', 'ID');
    }
}
