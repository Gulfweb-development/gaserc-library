<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchiveDocument extends Model
{
    protected $table = 'archivedocument';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Name',
        'ArchiveID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'ArchiveID' => 'integer',
        ];
    }

    public function archive(): BelongsTo
    {
        return $this->belongsTo(Archive::class, 'ArchiveID', 'ID');
    }
}
