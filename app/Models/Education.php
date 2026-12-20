<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Education extends Model
{
    protected $table = 'education';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'QualificationID',
        'GradeID',
        'Specialization',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'QualificationID' => 'integer',
            'GradeID' => 'integer',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class, 'GradeID', 'ID');
    }

    public function qualification(): BelongsTo
    {
        return $this->belongsTo(Qualification::class, 'QualificationID', 'ID');
    }
}
