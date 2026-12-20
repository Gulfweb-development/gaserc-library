<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobTitle extends Model
{
    protected $table = 'job_titles';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
        ];
    }

    public function jobData(): HasMany
    {
        return $this->hasMany(JobData::class, 'Jobs_ID', 'ID');
    }
}
