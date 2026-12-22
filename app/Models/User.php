<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\LimitsCorrespondenceAccess;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

// Front-end (library) accounts. Roles on the "user" guard decide library access; see AppServiceProvider gates.
class User extends Authenticatable implements HasMedia
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, InteractsWithMedia, LimitsCorrespondenceAccess, Notifiable;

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

    public function getImageUrlAttribute(): string
    {
        $url = $this->getFirstMediaUrl('users');

        return $url ?: asset('no-image.webp');
    }
}
