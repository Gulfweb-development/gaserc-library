<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegacyUser extends Model
{
    protected $table = 'legacy_users';

    protected $primaryKey = 'UserId';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $hidden = [
        'PasswordHash',
        'SecurityStamp',
    ];

    protected $fillable = [
        'UserId',
        'Email',
        'EmailConfirmed',
        'PasswordHash',
        'SecurityStamp',
        'PhoneNumber',
        'PhoneNumberConfirmed',
        'TwoFactorEnabled',
        'LockoutEndDateUtc',
        'LockoutEnabled',
        'AccessFailedCount',
        'UserName',
        'Discriminator',
        'Pages',
    ];

    protected function casts(): array
    {
        return [
            'EmailConfirmed' => 'boolean',
            'PhoneNumberConfirmed' => 'boolean',
            'TwoFactorEnabled' => 'boolean',
            'LockoutEndDateUtc' => 'datetime',
            'LockoutEnabled' => 'boolean',
            'AccessFailedCount' => 'integer',
        ];
    }

    public function userClaims(): HasMany
    {
        return $this->hasMany(UserClaim::class, 'IdentityUser_Id', 'UserId');
    }

    public function userLogins(): HasMany
    {
        return $this->hasMany(UserLogin::class, 'IdentityUser_Id', 'UserId');
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'IdentityUser_Id', 'UserId');
    }
}
