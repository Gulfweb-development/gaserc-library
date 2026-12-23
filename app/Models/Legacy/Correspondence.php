<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Correspondence extends Model
{
    protected $table = 'correspondence';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Create_Date',
        'Code',
        'BarCode',
        'HasBarCode',
        'HasAttachements',
        'General_Category_ID',
        'Message_Type_ID',
        'Financial_Category_ID',
        'Administrative_Category_ID',
        'Tournament_ID',
        'Has_General_Category',
        'Has_Financial_Category',
        'Has_Administrative_Category',
        'Subject',
        'Unit',
        'Side',
        'Country_ID',
        'Program_ID',
        'Has_Country',
        'Parent_Code',
        'Unit_ID',
        'Message_Date',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'Create_Date' => 'datetime',
            'HasBarCode' => 'boolean',
            'HasAttachements' => 'boolean',
            'General_Category_ID' => 'integer',
            'Message_Type_ID' => 'integer',
            'Financial_Category_ID' => 'integer',
            'Administrative_Category_ID' => 'integer',
            'Tournament_ID' => 'integer',
            'Has_General_Category' => 'boolean',
            'Has_Financial_Category' => 'boolean',
            'Has_Administrative_Category' => 'boolean',
            'Country_ID' => 'integer',
            'Program_ID' => 'integer',
            'Has_Country' => 'boolean',
            'Unit_ID' => 'integer',
            'Message_Date' => 'datetime',
        ];
    }

    public function administrativeCategory(): BelongsTo
    {
        return $this->belongsTo(AdministrativeCategory::class, 'Administrative_Category_ID', 'ID');
    }

    public function legacyCountry(): BelongsTo
    {
        return $this->belongsTo(LegacyCountry::class, 'Country_ID', 'ID');
    }

    public function financialCategory(): BelongsTo
    {
        return $this->belongsTo(FinancialCategory::class, 'Financial_Category_ID', 'ID');
    }

    public function generalCategory(): BelongsTo
    {
        return $this->belongsTo(GeneralCategory::class, 'General_Category_ID', 'ID');
    }

    public function messageType(): BelongsTo
    {
        return $this->belongsTo(MessageType::class, 'Message_Type_ID', 'ID');
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class, 'Tournament_ID', 'ID');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'Unit_ID', 'ID');
    }

    public function correspondenceAttachments(): HasMany
    {
        return $this->hasMany(CorrespondenceAttachment::class, 'Correspondence_ID', 'ID');
    }
}
