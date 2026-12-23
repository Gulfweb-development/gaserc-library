<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    protected $table = 'employees';

    protected $primaryKey = 'ID';

    public $timestamps = false;

    protected $fillable = [
        'Code',
        'Name',
        'BirthDate',
        'BirthPlace',
        'Gender',
        'NationalityID',
        'MartialStatusID',
        'AddessIn',
        'AddessOut',
        'Phone1',
        'Phone2',
        'Email',
        'NID',
        'PassportNo',
        'StartDate',
        'EndDate',
        'StayStartDate',
        'StayEndDate',
        'BankName',
        'IBAN',
        'BankAccountNo',
        'InActive',
        'JobTitle',
        'Qualification',
        'Specialization',
        'GraduationGrade',
        'GraduationDate',
    ];

    protected function casts(): array
    {
        return [
            'ID' => 'integer',
            'BirthDate' => 'datetime',
            'Gender' => 'integer',
            'NationalityID' => 'integer',
            'MartialStatusID' => 'integer',
            'StartDate' => 'datetime',
            'EndDate' => 'datetime',
            'StayStartDate' => 'datetime',
            'StayEndDate' => 'datetime',
            'InActive' => 'boolean',
            'GraduationDate' => 'datetime',
        ];
    }

    public function maritalStatus(): BelongsTo
    {
        return $this->belongsTo(MaritalStatus::class, 'MartialStatusID', 'ID');
    }

    public function nationality(): BelongsTo
    {
        return $this->belongsTo(Nationality::class, 'NationalityID', 'ID');
    }

    public function delegations(): HasMany
    {
        return $this->hasMany(Delegation::class, 'EmployeeID', 'ID');
    }

    public function education(): HasMany
    {
        return $this->hasMany(Education::class, 'EmployeeID', 'ID');
    }

    public function employeeDocuments(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class, 'EmployeeID', 'ID');
    }

    public function families(): HasMany
    {
        return $this->hasMany(Family::class, 'EmployeeID', 'ID');
    }

    public function jobData(): HasMany
    {
        return $this->hasMany(JobData::class, 'EmployeeID', 'ID');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class, 'EmployeeID', 'ID');
    }

    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class, 'EmployeeID', 'ID');
    }

    public function promotions(): HasMany
    {
        return $this->hasMany(Promotion::class, 'EmployeeID', 'ID');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'EmployeeID', 'ID');
    }

    public function trainings(): HasMany
    {
        return $this->hasMany(Training::class, 'EmployeeID', 'ID');
    }

    public function vacations(): HasMany
    {
        return $this->hasMany(Vacation::class, 'EmployeeID', 'ID');
    }
}
