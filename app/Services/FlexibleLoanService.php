<?php

namespace App\Services;


use App\Models\LoanRequest;
use App\Models\LoanInterestAccrual;
use App\Models\LoanRepayment;
use App\Models\LoanRepaymentInterestAllocation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FlexibleLoanService
{
    public function __construct(
        private FlexibleLoanInterestService $interestService
    ) {}

    /**
     * Record a flexible loan repayment.
     *
     * interest_only:
     *   Payment reduces unpaid interest only.
     *
     * principal_only:
     *   Payment reduces outstanding principal only.
     *
     * both:
     *   Payment settles interest first, then principal.
     */
    public function recordPayment(
        LoanRequest $loan,
        array $data,
        ?int $receivedBy = null
    ): LoanRepayment {

        return DB::transaction(function () use (
            $loan,
            $data,
            $receivedBy
        ) {

            $loan = LoanRequest::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== 'approved' || !$loan->released_at) {
                abort(422, 'This flexible loan is not available for repayment.');
            }

            if ($loan->loan_term !== null) {
                abort(422, 'This is not a flexible loan.');
            }

            $paymentType = $data['payment_type'] ?? null;

            if (!in_array($paymentType, [
                'interest_only',
                'principal_only',
                'both',
            ], true)) {
                abort(422, 'Invalid payment allocation type.');
            }

            $amount = round((float) $data['amount'], 2);

            if ($amount <= 0) {
                abort(422, 'Payment amount must be greater than zero.');
            }

            $paymentDate = Carbon::parse($data['payment_date'])
                ->startOfDay();

            /*
             * Generate monthly interest accruals due
             * as of the payment date.
             */
            $this->interestService->accrueDueInterest(
                $loan,
                $paymentDate
            );

            $loan->refresh();

            $outstandingPrincipal = round(
                (float) $loan->outstanding_principal,
                2
            );

            /*
             * Retrieve interest accruals up to the payment date.
             * Oldest unpaid interest will be settled first.
             */
            $accruals = LoanInterestAccrual::where(
                'loan_request_id',
                $loan->id
            )
                ->whereDate(
                    'accrual_date',
                    '<=',
                    $paymentDate->toDateString()
                )
                ->with('repaymentAllocations')
                ->orderBy('accrual_date')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Calculate total unpaid interest.
            $unpaidInterest = 0;

            foreach ($accruals as $accrual) {

                $alreadyPaid = $accrual->repaymentAllocations
                    ->sum('amount_paid');

                $remainingInterest = max(
                    0,
                    round(
                        (float) $accrual->interest_amount -
                        (float) $alreadyPaid,
                        2
                    )
                );

                $unpaidInterest += $remainingInterest;
            }

            $unpaidInterest = round($unpaidInterest, 2);

            $interestPaid = 0;
            $principalPaid = 0;

            /*
             * Determine payment allocation.
             */
            switch ($paymentType) {

                case 'interest_only':

                    if ($amount > $unpaidInterest) {
                        abort(
                            422,
                            'Payment exceeds the unpaid interest balance of ' .
                            number_format($unpaidInterest, 2) . '.'
                        );
                    }

                    $interestPaid = $amount;

                    break;

                case 'principal_only':

                    if ($amount > $outstandingPrincipal) {
                        abort(
                            422,
                            'Payment exceeds the outstanding principal of ' .
                            number_format($outstandingPrincipal, 2) . '.'
                        );
                    }

                    $principalPaid = $amount;

                    break;

                case 'both':

                    $totalOutstanding = round(
                        $outstandingPrincipal + $unpaidInterest,
                        2
                    );

                    if ($amount > $totalOutstanding) {
                        abort(
                            422,
                            'Payment exceeds the total outstanding balance of ' .
                            number_format($totalOutstanding, 2) . '.'
                        );
                    }

                    // Pay interest first.
                    $interestPaid = min(
                        $amount,
                        $unpaidInterest
                    );

                    // Remaining payment goes to principal.
                    $principalPaid = round(
                        $amount - $interestPaid,
                        2
                    );

                    break;
            }

            /*
             * Create repayment record.
             */
            $repayment = LoanRepayment::create([
                'loan_request_id' => $loan->id,
                'loan_installment_id' => null,
                'amount' => $amount,
                'payment_type' => $paymentType,
                'interest_paid' => $interestPaid,
                'principal_paid' => $principalPaid,
                'payment_date' => $paymentDate->toDateString(),
                'payment_method' => $data['payment_method'],
                'wallet_provider' => $data['payment_method'] === 'online_transfer'
                    ? ($data['wallet_provider'] ?? null)
                    : null,
                'reference_no' => $data['reference_no'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'received_by' => $receivedBy,
            ]);

            /*
             * Allocate interest payments to individual
             * monthly accrual records, oldest first.
             */
            $remainingInterestPayment = $interestPaid;

            foreach ($accruals as $accrual) {

                if ($remainingInterestPayment <= 0) {
                    break;
                }

                $alreadyPaid = $accrual->repaymentAllocations
                    ->sum('amount_paid');

                $remainingAccrualInterest = max(
                    0,
                    round(
                        (float) $accrual->interest_amount -
                        (float) $alreadyPaid,
                        2
                    )
                );

                if ($remainingAccrualInterest <= 0) {
                    continue;
                }

                $allocationAmount = min(
                    $remainingInterestPayment,
                    $remainingAccrualInterest
                );

                LoanRepaymentInterestAllocation::create([
                    'loan_repayment_id' => $repayment->id,
                    'interest_accrual_id' => $accrual->id,
                    'amount_paid' => $allocationAmount,
                ]);

                $remainingInterestPayment = round(
                    $remainingInterestPayment - $allocationAmount,
                    2
                );
            }

            /*
             * Update outstanding principal.
             */
            $newPrincipal = max(
                0,
                round(
                    $outstandingPrincipal - $principalPaid,
                    2
                )
            );

            $loan->update([
                'outstanding_principal' => $newPrincipal,
            ]);

            /*
             * Recalculate unpaid interest.
             */
            $this->interestService->recalculateAccruedInterest($loan);

            return $repayment->load([
                'loanRequest.employee',
                'receivedBy',
            ]);
        });
    }
}
