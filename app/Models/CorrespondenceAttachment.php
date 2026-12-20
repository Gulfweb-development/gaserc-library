<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceAttachment extends Model
{
    protected $table = 'correspondence_attachements';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $hidden = [
        'Attachement_File',
    ];

    protected $fillable = [
        'Name',
        'Attachement_File',
        'Correspondence_ID',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Correspondence_ID' => 'integer',
        ];
    }

    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(Correspondence::class, 'Correspondence_ID', 'ID');
    }
}
