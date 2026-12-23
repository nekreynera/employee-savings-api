<?php
namespace App\Services;

use App\Models\LoanRequest;
use App\Models\LoanInterestAccrual;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class FlexibleLoanInterestService
{
    /**
     * Generate prorated interest periods up to (but not including)
     * the supplied date.
     *
     * Interest formula:
     *
     * Principal x (Monthly Rate / 100) x (Elapsed Days / 30)
     *
     * Principal payments split the interest periods.
     * Unpaid interest is never added to principal.
     */
    public function accrueDueInterest(
        LoanRequest $loan,
        ?Carbon $asOf = null
    ): int {

        return DB::transaction(function () use ($loan, $asOf) {

            $loan = LoanRequest::whereKey($loan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (!$loan->released_at || $loan->status !== 'approved') {
                return 0;
            }

            $asOf = ($asOf ?? now())->copy()->startOfDay();

            $releaseDate = Carbon::parse($loan->released_at)
                ->startOfDay();

            if ($asOf->lte($releaseDate)) {
                return 0;
            }

            /*
             * Find the last recorded interest period.
             *
             * Continue from the day after that period ends
             * to avoid duplicating existing accruals.
             */
            $lastAccrual = LoanInterestAccrual::where(
                'loan_request_id',
                $loan->id
            )
                ->orderByDesc('period_end')
                ->first();

            $periodStart = $lastAccrual
                ? Carbon::parse($lastAccrual->period_end)
                    ->addDay()
                    ->startOfDay()
                : $releaseDate->copy();

            if ($periodStart->gte($asOf)) {
                $this->updateNextAccrualDate($loan, $releaseDate, $asOf);
                $this->recalculateAccruedInterest($loan);

                return 0;
            }

            $interestRate = (float) $loan->interest_rate;

            $createdCount = 0;

            while ($periodStart->lt($asOf)) {

                /*
                 * Find the next monthly anniversary.
                 */
                $nextMonthlyDate = $releaseDate->copy()
                    ->addMonthNoOverflow();

                while ($nextMonthlyDate->lte($periodStart)) {
                    $nextMonthlyDate->addMonthNoOverflow();
                }

                /*
                 * Find the next principal payment date.
                 *
                 * A payment on this date affects principal
                 * starting on this date, not before it.
                 */
                $nextPrincipalPaymentDate = $loan->repayments()
                    ->where('principal_paid', '>', 0)
                    ->whereDate(
                        'payment_date',
                        '>',
                        $periodStart->toDateString()
                    )
                    ->whereDate(
                        'payment_date',
                        '<',
                        $asOf->toDateString()
                    )
                    ->orderBy('payment_date')
                    ->value('payment_date');

                /*
                 * Determine the next boundary:
                 *
                 * 1. Next monthly anniversary
                 * 2. Next principal payment
                 * 3. The requested as-of date
                 */
                $nextBoundary = $asOf->copy();

                if ($nextMonthlyDate->lt($nextBoundary)) {
                    $nextBoundary = $nextMonthlyDate->copy();
                }

                if ($nextPrincipalPaymentDate) {

                    $paymentBoundary = Carbon::parse(
                        $nextPrincipalPaymentDate
                    )->startOfDay();

                    if ($paymentBoundary->lt($nextBoundary)) {
                        $nextBoundary = $paymentBoundary;
                    }
                }

                /*
                 * Calculate the period.
                 *
                 * The ending date is exclusive at the boundary.
                 * Example:
                 * Nov 2 to Nov 25 = Nov 2 through Nov 24.
                 */
                $periodEnd = $nextBoundary->copy()->subDay();

                $elapsedDays = $periodStart->diffInDays(
                    $nextBoundary
                );

                /*
                 * Calculate principal at the beginning
                 * of this interest period.
                 *
                 * Payments dated on the period start date
                 * are already effective for this period.
                 */
                $principalPaidBeforePeriod = $loan->repayments()
                    ->whereDate(
                        'payment_date',
                        '<=',
                        $periodStart->toDateString()
                    )
                    ->sum('principal_paid');

                $principalBalance = max(
                    0,
                    round(
                        (float) $loan->loan_amount -
                        (float) $principalPaidBeforePeriod,
                        2
                    )
                );

                if (
                    $elapsedDays > 0 &&
                    $principalBalance > 0 &&
                    $interestRate > 0
                ) {

                    $interestAmount = round(
                        $principalBalance *
                        ($interestRate / 100) *
                        ($elapsedDays / 30),
                        2
                    );

                    if ($interestAmount > 0) {

                        $accrual = LoanInterestAccrual::firstOrCreate(
                            [
                                'loan_request_id' => $loan->id,
                                'period_start' => $periodStart->toDateString(),
                                'period_end' => $periodEnd->toDateString(),
                            ],
                            [
                                'accrual_date' => $nextBoundary->toDateString(),
                                'principal_balance' => $principalBalance,
                                'interest_rate' => $interestRate,
                                'interest_amount' => $interestAmount,
                            ]
                        );

                        if ($accrual->wasRecentlyCreated) {
                            $createdCount++;
                        }
                    }
                }

                /*
                 * Continue from the next boundary.
                 *
                 * If this is a principal payment date,
                 * the next iteration will use the reduced principal.
                 */
                $periodStart = $nextBoundary->copy();
            }

            $this->updateNextAccrualDate($loan, $releaseDate, $asOf);

            $this->recalculateAccruedInterest($loan);

            return $createdCount;
        });
    }

    /**
     * Update the next scheduled monthly anniversary.
     */
    private function updateNextAccrualDate(
        LoanRequest $loan,
        Carbon $releaseDate,
        Carbon $asOf
    ): void {

        $nextDate = $releaseDate->copy()
            ->addMonthNoOverflow();

        while ($nextDate->lte($asOf)) {
            $nextDate->addMonthNoOverflow();
        }

        $loan->next_interest_accrual_date = $nextDate->toDateString();

        $loan->save();
    }

    /**
     * Recalculate the total unpaid interest from the ledger.
     */
    public function recalculateAccruedInterest(
        LoanRequest $loan
    ): float {

        $accruals = LoanInterestAccrual::where(
            'loan_request_id',
            $loan->id
        )
            ->with('repaymentAllocations')
            ->get();

        $unpaidInterest = $accruals->sum(function ($accrual) {

            $paid = $accrual->repaymentAllocations
                ->sum('amount_paid');

            return max(
                0,
                round(
                    (float) $accrual->interest_amount -
                    (float) $paid,
                    2
                )
            );
        });

        $unpaidInterest = round($unpaidInterest, 2);

        $loan->update([
            'accrued_interest' => $unpaidInterest,
        ]);

        return $unpaidInterest;
    }
}
