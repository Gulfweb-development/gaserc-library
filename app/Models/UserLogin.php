<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserLogin extends Model
{
    protected $table = 'userlogins';

    // shortcut: composite PK (LoginProvider,ProviderKey,UserId) unsupported by Eloquent; update/delete via query builder.
    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'LoginProvider',
        'ProviderKey',
        'UserId',
        'IdentityUser_Id',
    ];

    protected function casts(): array
    {
        return [
        ];
    }

    public function legacyUser(): BelongsTo
    {
        return $this->belongsTo(LegacyUser::class, 'IdentityUser_Id', 'UserId');
    }
}
