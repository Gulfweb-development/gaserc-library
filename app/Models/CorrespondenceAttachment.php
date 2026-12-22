<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class CorrespondenceAttachment extends Model implements HasMedia
{
    use InteractsWithMedia;

    public const STATUS_OK = 'ok';

    public const STATUS_MISSING = 'missing';

    public const STATUS_DAMAGED = 'damaged';

    protected $fillable = ['legacy_id', 'correspondence_id', 'name', 'file_status'];

    public function correspondence(): BelongsTo
    {
        return $this->belongsTo(Correspondence::class);
    }

    public function registerMediaCollections(): void
    {
        // Private disk: files are only reachable through the app's permission-checked download.
        $this->addMediaCollection('file')->singleFile()->useDisk('local');
    }
}
