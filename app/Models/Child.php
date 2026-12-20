<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Child extends Model
{
    protected $table = 'children';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
        'Gender',
        'BirthDate',
        'NID',
        'FamilyID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Gender' => 'boolean',
            'BirthDate' => 'datetime',
            'FamilyID' => 'integer',
        ];
    }

    public function family(): BelongsTo
    {
        return $this->belongsTo(Family::class, 'FamilyID', 'ID');
    }
}
