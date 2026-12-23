<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanRepaymentInterestAllocation extends Model
{
    protected $fillable = [
        'loan_repayment_id',
        'interest_accrual_id',
        'amount_paid',
    ];

    public function repayment(): BelongsTo
    {
        return $this->belongsTo(
            LoanRepayment::class,
            'loan_repayment_id'
        );
    }

    public function interestAccrual(): BelongsTo
    {
        return $this->belongsTo(
            LoanInterestAccrual::class,
            'interest_accrual_id'
        );
    }
}