<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    protected $table = 'grade';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
        ];
    }

    public function education(): HasMany
    {
        return $this->hasMany(Education::class, 'GradeID', 'ID');
    }
}
