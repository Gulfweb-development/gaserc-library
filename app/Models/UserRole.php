<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserRole extends Model
{
    protected $table = 'userroles';

    // shortcut: composite PK (UserId,RoleId) unsupported by Eloquent; update/delete via query builder.
    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = [
        'UserId',
        'RoleId',
        'IdentityUser_Id',
    ];

    protected function casts(): array
    {
        return [
        ];
    }

    public function legacyRole(): BelongsTo
    {
        return $this->belongsTo(LegacyRole::class, 'RoleId', 'Id');
    }

    public function legacyUser(): BelongsTo
    {
        return $this->belongsTo(LegacyUser::class, 'IdentityUser_Id', 'UserId');
    }
}
