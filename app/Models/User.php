<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\LimitsCorrespondenceAccess;
use App\Support\AccessLog;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

// Front-end (library) accounts. `access` + `can_download` decide library access; see AppServiceProvider gates.
class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithMedia, LimitsCorrespondenceAccess, Notifiable;

    public const ACCESS_PUBLIC = 'public';

    public const ACCESS_FULL = 'full';

    public const ACCESS_UNITS = 'units';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'mobile',
        'organization',
        'is_active',
        'reviewed_at',
        'access',
        'can_download',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'reviewed_at' => 'datetime',
            'can_download' => 'boolean',
        ];
    }

    /** Letters this user saved or opened; pivot saved_at / viewed_at say which. */
    public function letters(): BelongsToMany
    {
        return $this->belongsToMany(Correspondence::class)->withPivot('saved_at', 'viewed_at');
    }

    public function savedLetters(): BelongsToMany
    {
        return $this->letters()->wherePivotNotNull('saved_at')->orderByPivot('saved_at', 'desc');
    }

    public function viewedLetters(): BelongsToMany
    {
        return $this->letters()->wherePivotNotNull('viewed_at')->orderByPivot('viewed_at', 'desc');
    }

    public function searchHistories(): HasMany
    {
        return $this->hasMany(SearchHistory::class)->latest('updated_at');
    }

    /** Sets a pivot timestamp (saved_at / viewed_at) to now, or clears it, creating the row if needed. */
    public function markLetter(Correspondence $letter, string $column, bool $on = true): void
    {
        $value = $on ? now() : null;
        $this->letters()->syncWithoutDetaching([$letter->id => [$column => $value]]);
    }

    /** Remembers a search term; drops the shorter terms typed on the way to it ("كي" before "كي نت"). */
    public function rememberSearch(string $term): void
    {
        $this->searchHistories()->whereRaw('? like concat(term, ?)', [$term, '%'])->delete();
        $this->searchHistories()->create(['term' => $term]);
    }

    protected static function booted(): void
    {
        // The unit picker is hidden (so not saved) once another level is chosen; clear stale units here.
        // Block body on purpose: a listener returning false would stop the activity logger after it.
        static::updated(function (User $user): void {
            if ($user->wasChanged('access') && $user->access !== self::ACCESS_UNITS) {
                $user->syncLibraryUnits([]);
            }
        });
    }

    /** Full details (within any unit limit): access "full" or "units". */
    public function canReadDetails(): bool
    {
        return in_array($this->access, [self::ACCESS_FULL, self::ACCESS_UNITS], true);
    }

    /** Sets the unit limit (only meaningful for the "units" level). Logged like other access changes. */
    public function syncLibraryUnits(array $unitIds): void
    {
        $old = $this->accessibleUnits()->pluck('name');
        $this->accessibleUnits()->sync($unitIds);
        AccessLog::changed($this, 'accessibleUnits', $old, $this->accessibleUnits()->pluck('name'));
    }

    /** Approve: active, with the given access. Reject: disabled. Either way it leaves the pending list. */
    public function review(bool $approve, array $access = []): void
    {
        $this->update([
            'is_active' => $approve,
            'reviewed_at' => now(),
            ...($approve ? ['access' => $access['access'] ?? self::ACCESS_PUBLIC, 'can_download' => (bool) ($access['can_download'] ?? false)] : []),
        ]);

        if ($approve && $this->access === self::ACCESS_UNITS) {
            $this->syncLibraryUnits($access['unit_ids'] ?? []);
        }
    }

    public function getImageUrlAttribute(): string
    {
        $url = $this->getFirstMediaUrl('users');

        return $url ?: asset('no-image.webp');
    }
}
