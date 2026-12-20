<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class License extends Model
{
    protected $table = 'licenses';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Title',
        'No',
        'StartDate',
        'EndDate',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'StartDate' => 'datetime',
            'EndDate' => 'datetime',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }
}
