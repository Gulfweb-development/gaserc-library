<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserClaim extends Model
{
    protected $table = 'userclaims';

    protected $primaryKey = 'Id';

    public $timestamps = false;

    protected $fillable = [
        'UserId',
        'ClaimType',
        'ClaimValue',
        'IdentityUser_Id',
    ];

    protected function casts(): array
    {
        return [
            'Id' => 'integer',
        ];
    }

    public function legacyUser(): BelongsTo
    {
        return $this->belongsTo(LegacyUser::class, 'IdentityUser_Id', 'UserId');
    }
}
