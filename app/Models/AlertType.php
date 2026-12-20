<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AlertType extends Model
{
    protected $table = 'alerttype';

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
