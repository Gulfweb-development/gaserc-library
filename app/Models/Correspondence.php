<?php

namespace App\Models;

use App\Models\Concerns\HasTranslatedFields;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Correspondence extends Model
{
    use HasTranslatedFields;

    protected $fillable = [
        'legacy_id',
        'code',
        'barcode',
        'subject',
        'subject_en',
        'side',
        'side_en',
        'message_date',
        'message_type_id',
        'general_category_id',
        'financial_category_id',
        'administrative_category_id',
        'school_year_id',
        'program_id',
        'correspondence_country_id',
        'parent_id',
        'parent_code',
    ];

    protected function casts(): array
    {
        return [
            'message_date' => 'date',
        ];
    }

    /** Message type "صادر" is outgoing; "وارد" (or none) is incoming. Needs messageType loaded to avoid a query. */
    public function isOutgoing(): bool
    {
        return $this->messageType?->name === 'صادر';
    }

    public function messageType(): BelongsTo
    {
        return $this->belongsTo(MessageType::class);
    }

    public function generalCategory(): BelongsTo
    {
        return $this->belongsTo(GeneralCategory::class);
    }

    public function financialCategory(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class);
    }

    public function administrativeCategory(): BelongsTo
    {
        return $this->belongsTo(AdministrativeCategory::class);
    }

    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function country(): BelongsTo
    {
        return $this->belongsTo(CorrespondenceCountry::class, 'correspondence_country_id');
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CorrespondenceAttachment::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * Letters the account may see: a limited account sees only letters in one of its units
     * and/or general categories. Null, or an account without limits, sees everything.
     */
    #[Scope]
    protected function visibleTo(Builder $query, $account): void
    {
        if (! $account || ! method_exists($account, 'accessibleUnits')) {
            return;
        }

        $units = $account->accessibleUnits()->pluck('units.id');
        $categories = $account->accessibleCategories()->pluck('general_categories.id');

        $query
            ->when($units->isNotEmpty(), fn ($q) => $q->whereHas('units', fn ($u) => $u->whereKey($units)))
            ->when($categories->isNotEmpty(), fn ($q) => $q->whereIn('general_category_id', $categories));
    }
}
