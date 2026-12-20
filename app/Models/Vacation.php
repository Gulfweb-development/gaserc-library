<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Vacation extends Model
{
    protected $table = 'vacations';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'FromDate',
        'ToDate',
        'VacationTypeID',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'FromDate' => 'datetime',
            'ToDate' => 'datetime',
            'VacationTypeID' => 'integer',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }

    public function vacationType(): BelongsTo
    {
        return $this->belongsTo(VacationType::class, 'VacationTypeID', 'ID');
    }
}
