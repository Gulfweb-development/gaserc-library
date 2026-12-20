<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Training extends Model
{
    protected $table = 'training';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Title',
        'Place',
        'DueDate',
        'Duration',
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
