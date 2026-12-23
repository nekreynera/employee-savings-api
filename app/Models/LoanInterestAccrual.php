<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\LoanRepaymentInterestAllocation;

class LoanInterestAccrual extends Model
{
    protected $fillable = [
        'loan_request_id',
        'period_start',
        'period_end',
        'accrual_date',
        'principal_balance',
        'interest_rate',
        'interest_amount',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'accrual_date' => 'date',
        'principal_balance' => 'decimal:2',
        'interest_rate' => 'decimal:2',
        'interest_amount' => 'decimal:2',
    ];

    public function loanRequest(): BelongsTo
    {
        return $this->belongsTo(LoanRequest::class);
    }

    public function repaymentAllocations(): HasMany
    {
        return $this->hasMany(
            LoanRepaymentInterestAllocation::class,
            'interest_accrual_id'
        );
    }
}
