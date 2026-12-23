<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenaltyType extends Model
{
    protected $table = 'penaltytype';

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
}
