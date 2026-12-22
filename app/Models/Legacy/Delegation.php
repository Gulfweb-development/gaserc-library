<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Delegation extends Model
{
    protected $table = 'delegation';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Title',
        'DueDate',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'DueDate' => 'datetime',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }
}
