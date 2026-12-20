<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nationality extends Model
{
    protected $table = 'nationality';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'englishname',
        'Name',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
        ];
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class, 'NationalityID', 'ID');
    }
}
