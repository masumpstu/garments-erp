<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\Carbon;

class Employee extends BaseModel
{
    use BelongsToCompany;

    public array $scopeColumns = ['factory_id', 'unit_id'];

    protected $casts = [
        'dob' => 'date',
        'joining_date' => 'date',
        'probation_end_date' => 'date',
        'confirmation_date' => 'date',
        'separated_at' => 'date',
        'education' => 'array',
        'experience' => 'array',
        'stamp_applicable' => 'boolean',
    ];

    public const STATUSES = ['probation', 'active', 'separated'];

    public function factory()
    {
        return $this->belongsTo(Factory::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }

    public function section()
    {
        return $this->belongsTo(Section::class);
    }

    public function line()
    {
        return $this->belongsTo(Line::class);
    }

    public function designation()
    {
        return $this->belongsTo(Designation::class);
    }

    public function wageGrade()
    {
        return $this->belongsTo(WageGrade::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function documents()
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function salaries()
    {
        return $this->hasMany(EmployeeSalary::class)->orderByDesc('effective_from')->orderByDesc('id');
    }

    public function attendance()
    {
        return $this->hasMany(AttendanceDay::class);
    }

    public function leaves()
    {
        return $this->hasMany(LeaveApplication::class);
    }

    public function hrActions()
    {
        return $this->hasMany(HrAction::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    public function user()
    {
        return $this->hasOne(User::class);
    }

    public function getLabelAttribute(): string
    {
        $n = app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;

        return $this->employee_code.' - '.$n;
    }

    public function getDisplayNameAttribute(): string
    {
        return app()->getLocale() === 'bn' && $this->name_bn ? $this->name_bn : $this->name;
    }

    public function scopeActive($q)
    {
        return $q->where('status', '!=', 'separated');
    }

    /** Salary structure effective on a date. */
    public function salaryOn($date): ?EmployeeSalary
    {
        $d = Carbon::parse($date)->toDateString();

        return $this->salaries()->where('effective_from', '<=', $d)->first();
    }

    public function currentSalary(): ?EmployeeSalary
    {
        return $this->salaryOn(now());
    }

    public function ageOn($date = null): ?int
    {
        return $this->dob ? $this->dob->diffInYears(Carbon::parse($date ?? now())) : null;
    }

    /** Completed years of service at a date (floored). */
    public function serviceYears($date = null): int
    {
        return (int) floor($this->joining_date->floatDiffInYears(Carbon::parse($date ?? now())));
    }

    public function serviceMonths($date = null): int
    {
        return (int) floor($this->joining_date->floatDiffInMonths(Carbon::parse($date ?? now())));
    }

    public function photoUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : null;
    }
}
