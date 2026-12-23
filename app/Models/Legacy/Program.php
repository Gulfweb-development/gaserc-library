<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $table = 'legacy_programs';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Code',
        'Name',
        'Notes',
        'Tournament_ID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Tournament_ID' => 'integer',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'Tournament_ID', 'ID');
    }

    public function archives(): HasMany
    {
        return $this->hasMany(Archive::class, 'Program_ID', 'ID');
    }
}
