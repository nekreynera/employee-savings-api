<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

use App\Models\Employee;
use App\Models\LoanRequest;
use Illuminate\Support\Facades\DB;

use App\Models\LoanInstallment;
use Carbon\Carbon;

class LoanController extends Controller
{

    
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,approved,rejected,cancelled',
        ]);

        $loans = LoanRequest::query()
             ->with([
                'employee' => function ($query) {
                    $query->withSum([
                        'contributions as total_contributions' =>
                            fn ($contributionQuery) =>
                                $contributionQuery->where('status', 'posted')
                    ], 'amount');
                },
                 'installments' => function ($query) {
                    $query->orderBy('installment_no');
                },
            ])
            ->when($request->search, function ($query, $search) {
                $query->whereHas('employee', function ($employeeQuery) use ($search) {
                    $employeeQuery->where(function ($q) use ($search) {
                        $q->where('employee_no', 'like', "%{$search}%")
                            ->orWhere('first_name', 'like', "%{$search}%")
                            ->orWhere('middle_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%");
                    });
                });
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->paginate(15);

        $loans->getCollection()->each(function ($loan) {
            if ($loan->employee) {
                $loan->employee->append('full_name');
            }
        });

        return response()->json($loans);
    }

   
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'loan_amount' => 'required|numeric|gt:0',
            'loan_term' => [
                'required',
                function ($attribute, $value, $fail) {
                    if ($value === 'flexible') {
                        return;
                    }

                    if (!in_array((int) $value, [3, 6, 9, 12], true)) {
                        $fail('The selected loan term is invalid.');
                    }
                },
            ],
            'loan_purpose' => 'required|string|max:1000',
            'payment_schedule_type' => [
                'required',
                'in:release_date,salary_period_10,salary_period_25',
            ],
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        if ($employee->status !== 'active') {
            return response()->json([
                'message' => 'Only active employees can submit loan applications.',
            ], 422);
        }

        // Determine loan term
        $isFlexible = $validated['loan_term'] === 'flexible';

        $months = $isFlexible
            ? null
            : (int) $validated['loan_term'];

        // Configured monthly interest rate
        $interestRate = (float) config('loans.monthly_interest_rate', 1);

        $principal = (float) $validated['loan_amount'];

        if ($isFlexible) {
            // Flexible loan: diminishing balance.
            // Actual interest will be calculated based on outstanding
            // principal and actual payment dates.
            $totalInterest = 0;
            $totalPayable = $principal;
            $monthlyInstallment = 0;
        } else {
            // Fixed-term loan: existing flat interest computation.
            $totalInterest = round(
                $principal * ($interestRate / 100) * $months,
                2
            );

            $totalPayable = round($principal + $totalInterest, 2);

            $monthlyInstallment = round(
                $totalPayable / $months,
                2
            );
        }

        // Prevent multiple pending applications for the same employee.
        $hasPendingRequest = LoanRequest::where('employee_id', $employee->id)
            ->where('status', 'pending')
            ->exists();

        if ($hasPendingRequest) {
            return response()->json([
                'message' => 'This employee already has a pending loan application.',
            ], 422);
        }

        $loanRequest = DB::transaction(function () use (
            $validated,
            $employee,
            $interestRate,
            $totalInterest,
            $totalPayable,
            $monthlyInstallment,
            $months
        ) {
            return LoanRequest::create([
                'employee_id' => $employee->id,
                'loan_amount' => $validated['loan_amount'],
                'loan_term' => $months,
                'interest_rate' => $interestRate,
                'total_interest' => $totalInterest,
                'total_payable' => $totalPayable,
                'monthly_installment' => $monthlyInstallment,
                'loan_purpose' => $validated['loan_purpose'],

                'payment_schedule_type' => $validated['payment_schedule_type'],

                'status' => 'pending',
            ]);
        });

        $loanRequest->load('employee');

        return response()->json([
            'message' => 'Loan application submitted successfully.',
            'data' => $loanRequest,
        ], 201);
    }


    
    public function approve(Request $request, LoanRequest $loanRequest)
    {
        return $this->reviewLoanRequest($request, $loanRequest, 'approved');
    }

    public function reject(Request $request, LoanRequest $loanRequest)
    {
        return $this->reviewLoanRequest($request, $loanRequest, 'rejected');
    }

    public function cancel(LoanRequest $loanRequest)
    {
        if ($loanRequest->status !== 'pending') {
            return response()->json([
                'message' => 'Only pending loan applications can be cancelled.',
            ], 422);
        }

        $loanRequest->update([
            'status' => 'cancelled',
        ]);

        return response()->json([
            'message' => 'Loan application cancelled successfully.',
            'data' => $loanRequest,
        ]);
    }

    
    private function reviewLoanRequest(
        Request $request,
        LoanRequest $loanRequest,
        string $status
    ) {
        $validated = $request->validate([
            'remarks' => $status === 'rejected'
                ? 'required|string|max:1000'
                : 'nullable|string|max:1000',
        ]);

        $updatedLoan = DB::transaction(function () use (
            $loanRequest,
            $validated,
            $status
        ) {
            $loan = LoanRequest::whereKey($loanRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($loan->status !== 'pending') {
                abort(422, 'This loan application has already been reviewed.');
            }

            $now = now();

           $loan->update([
                'status' => $status,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'remarks' => $validated['remarks'] ?? null,
            ]);

            if ($status === 'approved') {

                if (is_null($loan->loan_term)) {

                    // Flexible loan: initialize and release.
                    app(\App\Services\FlexibleLoanService::class)
                        ->release($loan, now());

                } else {

                    // Fixed-term loan: mark as released and generate installments.
                    $loan->update([
                        'released_at' => now()->toDateString(),
                    ]);

                    $this->generateInstallments($loan);
                }
            }

            return $loan->load([
                'employee',
                'installments',
            ]);
        });

        return response()->json([
            'message' => "Loan application {$status} successfully.",
            'data' => $updatedLoan,
        ]);
    }


    private function generateInstallments(LoanRequest $loan): void
    {
        $releaseDate = now()->startOfDay();
        $term = (int) $loan->loan_term;

        // Determine first payment date.
        switch ($loan->payment_schedule_type) {

            case 'release_date':
                $firstPaymentDate = $releaseDate->copy()
                    ->addMonthNoOverflow();
                break;

            case 'salary_period_10':
            case 'salary_period_25':

                $preferredDay = $loan->payment_schedule_type === 'salary_period_10'
                    ? 10
                    : 25;

                // First eligible payment date: at least 30 days after release.
                $eligibleDate = $releaseDate->copy()->addDays(30);

                $firstPaymentDate = $eligibleDate->copy()
                    ->startOfMonth()
                    ->day($preferredDay);

                if ($firstPaymentDate->lt($eligibleDate)) {
                    $firstPaymentDate->addMonthNoOverflow();
                }

                break;

            default:
                throw new \InvalidArgumentException(
                    'Invalid payment schedule type.'
                );
        }

        // Calculate installments.
        $totalPayable = (float) $loan->total_payable;
        $regularInstallment = round($totalPayable / $term, 2);
        $totalScheduled = 0;

        for ($i = 0; $i < $term; $i++) {

            $dueDate = $firstPaymentDate->copy()
                ->addMonthsNoOverflow($i);

            // Adjust final installment to account for rounding.
            $amountDue = $i === $term - 1
                ? round($totalPayable - $totalScheduled, 2)
                : $regularInstallment;

            LoanInstallment::create([
                'loan_request_id' => $loan->id,
                'installment_no' => $i + 1,
                'due_date' => $dueDate->format('Y-m-d'),
                'amount_due' => $amountDue,
                'amount_paid' => 0,
                'status' => 'pending',
            ]);

            $totalScheduled += $amountDue;
        }
    }

}
