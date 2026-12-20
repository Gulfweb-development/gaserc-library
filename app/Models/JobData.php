<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobData extends Model
{
    protected $table = 'jobdata';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'EmployeeID',
        'HireDate',
        'Jobs_ID',
        'Units_ID',
        'EndDate',
        'EndReason',
        'ExtendDate',
        'Description',
        'JobName',
        'UnitName',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'EmployeeID' => 'integer',
            'HireDate' => 'datetime',
            'Jobs_ID' => 'integer',
            'Units_ID' => 'integer',
            'EndDate' => 'datetime',
            'EndReason' => 'boolean',
            'ExtendDate' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }

    public function jobTitle(): BelongsTo
    {
        return $this->belongsTo(JobTitle::class, 'Jobs_ID', 'ID');
    }
}
