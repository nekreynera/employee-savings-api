<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
     protected $fillable = [
        'loan_request_id',
        'loan_installment_id',
        'amount',
        'payment_type',
        'interest_paid',
        'principal_paid',
        'payment_date',
        'payment_method',
        'wallet_provider',
        'reference_no',
        'remarks',
        'received_by',
    ];

    protected $casts = [
            'amount' => 'decimal:2',
            'interest_paid' => 'decimal:2',
            'principal_paid' => 'decimal:2',
            'payment_date' => 'date',
        ];

    public function loanRequest()
    {
        return $this->belongsTo(LoanRequest::class);
    }
   public function installment()
    {
        return $this->belongsTo(
            LoanInstallment::class,
            'loan_installment_id'
        );
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function interestAllocations()
    {
        return $this->hasMany(
            LoanRepaymentInterestAllocation::class,
            'loan_repayment_id'
        );
    }
}
