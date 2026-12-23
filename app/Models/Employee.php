<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'applicant_type',
        'applicant_name',
        'contact_number',
        'loan_amount',
        'loan_term',
        'payment_schedule_type',
        'interest_rate',
        'total_interest',
        'total_payable',
        'monthly_installment',
        'loan_purpose',
        'status',
        'reviewed_by',
        'reviewed_at',
        'remarks',
        'released_at',
        'next_payment_date',
        'next_interest_accrual_date',
        'outstanding_principal',
        'accrued_interest',
    ];

    protected function casts(): array
    {
        return [
            'date_hired' => 'date',
            'contribution_amount' => 'decimal:2',
        ];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }

    public function contributionBatches(): HasMany
    {
        return $this->hasManyThrough(
            ContributionBatch::class,
            Contribution::class,
            'employee_id',
            'id',
            'id',
            'contribution_batch_id'
        );
    }

    public function getFullNameAttribute(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
            $this->suffix,
        ])));
    }

    public function loanRequests()
    {
        return $this->hasMany(LoanRequest::class);
    }
}