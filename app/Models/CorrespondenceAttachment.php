<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CorrespondenceAttachment extends Model
{
    protected $fillable = ['legacy_id', 'correspondence_id', 'name'];

    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(Correspondence::class);
    }
}
