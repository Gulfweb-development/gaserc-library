<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VacationType extends Model
{
    protected $table = 'vacationtype';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Title',
        'NoDays',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'NoDays' => 'integer',
        ];
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class, 'VacationTypeID', 'ID');
    }
}
