<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Penalty extends Model
{
    protected $table = 'penalty';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'PenaltyTypeID',
        'DueDate',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'Id' => 'integer',
            'PenaltyTypeID' => 'integer',
            'DueDate' => 'datetime',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }
}
