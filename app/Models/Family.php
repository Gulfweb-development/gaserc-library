<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Family extends Model
{
    protected $table = 'family';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Size',
        'Name',
        'BirthDate',
        'NID',
        'EmployeeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Size' => 'integer',
            'BirthDate' => 'datetime',
            'EmployeeID' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'EmployeeID', 'ID');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'FamilyID', 'ID');
    }
}
