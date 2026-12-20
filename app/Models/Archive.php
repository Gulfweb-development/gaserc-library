<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Archive extends Model
{
    protected $table = 'archive';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Title',
        'Create_Date',
        'General_Category_ID',
        'Tournament_ID',
        'Program_ID',
        'ProgramNo',
        'Stuff',
        'Notes',
        'DocTypeID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Create_Date' => 'datetime',
            'General_Category_ID' => 'integer',
            'Tournament_ID' => 'integer',
            'Program_ID' => 'integer',
            'DocTypeID' => 'integer',
        ];
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class, 'DocTypeID', 'ID');
    }

    public function generalCategory(): BelongsTo
    {
        return $this->belongsTo(GeneralCategory::class, 'General_Category_ID', 'ID');
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'Program_ID', 'ID');
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'Tournament_ID', 'ID');
    }

    public function archiveDocuments(): HasMany
    {
        return $this->hasMany(ArchiveDocument::class, 'ArchiveID', 'ID');
    }
}
