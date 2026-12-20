<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LegacyRole extends Model
{
    protected $table = 'legacy_roles';

    protected $primaryKey = 'Id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'Id',
        'Name',
    ];

    protected function casts(): array
    {
        return [
        ];
    }

    public function userRoles(): HasMany
    {
        return $this->hasMany(UserRole::class, 'RoleId', 'Id');
    }
}
