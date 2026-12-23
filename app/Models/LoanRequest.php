<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'loan_amount',
        'loan_term',
        'interest_rate',
        'total_interest',
        'total_payable',
        'monthly_installment',
        'loan_purpose',
        'status',
        'reviewed_by',
        'reviewed_at',
        'remarks',
        'payment_schedule_type',
         // Flexible loan fields
        'released_at',
        'next_payment_date',
        'next_interest_accrual_date',
        'outstanding_principal',
        'accrued_interest',
         'applicant_type',
        'applicant_name',
        'contact_number',

    ];

    protected $casts = [
        'loan_amount' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'total_interest' => 'decimal:2',
        'total_payable' => 'decimal:2',
        'monthly_installment' => 'decimal:2',
        'reviewed_at' => 'datetime',

        'released_at' => 'date',
        'next_payment_date' => 'date',
        'next_interest_accrual_date' => 'date',
        'outstanding_principal' => 'decimal:2',
        'accrued_interest' => 'decimal:2',
        

    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function installments()
    {
        return $this->hasMany(LoanInstallment::class);
    }

    public function interestAccruals()
    {
        return $this->hasMany(LoanInterestAccrual::class);
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function getBorrowerNameAttribute()
    {
        if ($this->applicant_type === 'non_member') {
            return $this->applicant_name;
        }

        return $this->employee
            ? $this->employee->full_name
            : 'N/A';
    }
  
}
