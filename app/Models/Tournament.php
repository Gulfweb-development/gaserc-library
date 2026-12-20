<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    protected $table = 'tournament';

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
        return $this->hasMany(Archive::class, 'Tournament_ID', 'ID');
    }

    public function correspondences(): HasMany
    {
        return $this->hasMany(Correspondence::class, 'Tournament_ID', 'ID');
    }

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class, 'Tournament_ID', 'ID');
    }
}
