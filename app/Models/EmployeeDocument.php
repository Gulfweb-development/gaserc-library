<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeDocument extends Model
{
    protected $table = 'employeedocuments';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
        'FromDate',
        'ToDate',
        'EmployeeID',
        'DocumentID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'FromDate' => 'datetime',
            'ToDate' => 'datetime',
            'EmployeeID' => 'integer',
            'DocumentID' => 'integer',
        ];
    }

    public function employeeDocumentType(): BelongsTo
    {
        return $this->belongsTo(EmployeeDocumentType::class, 'DocumentID', 'ID');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }
}
