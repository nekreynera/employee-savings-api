<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoanInstallment;
use App\Models\LoanRepayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Carbon\Carbon;
use App\Models\LoanRequest;

use App\Services\FlexibleLoanService;



class LoanPaymentController extends Controller
{
    /**
     * Display loan installments and payment summary.
     */
    public function index()
    {
        // Fixed-term loan installments
        $fixedTermLoans = LoanInstallment::with([
            'loanRequest.employee',
            'repayments',
        ])
            ->whereHas('loanRequest', function ($query) {
                $query->where('status', 'approved')
                    ->whereNotNull('loan_term');
            })
            ->orderBy('due_date')
            ->get();

        // Flexible loans
        $flexibleLoans = LoanRequest::with('employee')
            ->where('status', 'approved')
            ->whereNull('loan_term')
            ->whereNotNull('released_at')
            ->latest()
            ->get()
            ->map(function ($loan) {
                $loan->total_outstanding = round(
                    (float) $loan->outstanding_principal +
                    (float) $loan->accrued_interest,
                    2
                );

                if ($loan->employee) {
                    $loan->employee->append('full_name');
                }

                return $loan;
            });

        // Fixed-term outstanding balance
        $fixedOutstanding = $fixedTermLoans->sum(function ($installment) {
            return max(
                0,
                (float) $installment->amount_due -
                (float) $installment->amount_paid
            );
        });

        // Flexible loan outstanding balance
        $flexibleOutstanding = $flexibleLoans->sum('total_outstanding');

        // Overdue installments
        $overdueInstallments = $fixedTermLoans->filter(function ($installment) {
            return $installment->status !== 'paid'
                && Carbon::parse($installment->due_date)->lt(today());
        })->count();

        // Payments recorded this month
        $paymentsThisMonth = LoanRepayment::whereBetween('payment_date', [
            now()->startOfMonth()->toDateString(),
            now()->endOfMonth()->toDateString(),
        ])->sum('amount');

        return response()->json([
            'fixed_term_loans' => $fixedTermLoans,
            'flexible_loans' => $flexibleLoans,

            'summary' => [
                'total_outstanding' => round(
                    $fixedOutstanding + $flexibleOutstanding,
                    2
                ),
                'overdue_installments' => $overdueInstallments,
                'payments_this_month' => (float) $paymentsThisMonth,
            ],
        ]);
    }

    /**
     * Record a flexible loan repayment.
     */
    public function storeFlexibleRepayment(Request $request,LoanRequest $loanRequest,FlexibleLoanService $flexibleLoanService)
    {
        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
            'payment_type' => [
                'required',
                Rule::in([
                    'interest_only',
                    'principal_only',
                    'both',
                ]),
            ],
            'payment_date' => [
                'required',
                'date',
            ],
            'payment_method' => [
                'required',
                Rule::in(['cash', 'online_transfer']),
            ],
            'wallet_provider' => [
                'nullable',
                'required_if:payment_method,online_transfer',
                Rule::in(['Bank Transfer', 'GCash', 'Maya']),
            ],
            'reference_no' => [
                'nullable',
                'string',
                'max:255',
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $repayment = $flexibleLoanService->recordPayment(
            $loanRequest,
            $validated,
            auth()->id()
        );

        return response()->json([
            'message' => 'Flexible loan repayment recorded successfully.',
            'data' => $repayment->load([
                'loanRequest.employee',
                'receivedBy',
            ]),
        ], 201);
    }

    /**
     * Display an installment and its repayment history.
     */
    public function show($id)
    {
        $installment = LoanInstallment::with([
            'loanRequest.employee',
            'repayments.receivedBy',
        ])->findOrFail($id);

        $balance = max(
            0,
            (float) $installment->amount_due -
            (float) $installment->amount_paid
        );

        return response()->json([
            'data' => $installment,
            'balance' => $balance,
        ]);
    }

    /**
     * Record a loan repayment.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'loan_installment_id' => [
                'required',
                'integer',
                'exists:loan_installments,id',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,2',
            ],
            'payment_date' => [
                'required',
                'date',
            ],
            'payment_method' => [
                'required',
                Rule::in(['cash', 'online_transfer']),
            ],
            'wallet_provider' => [
                'nullable',
                'required_if:payment_method,online_transfer',
                Rule::in(['Bank Transfer', 'GCash', 'Maya']),
            ],
            'reference_no' => [
                'nullable',
                'string',
                'max:255',
            ],
            'remarks' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $repayment = DB::transaction(function () use ($validated) {

            // Lock the installment to prevent concurrent overpayments.
            $installment = LoanInstallment::with('loanRequest')
                ->whereKey($validated['loan_installment_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (!$installment->loanRequest ||
                $installment->loanRequest->status !== 'approved') {
                abort(422, 'This loan is not approved for repayment.');
            }

            if ($installment->status === 'paid') {
                abort(422, 'This installment has already been fully paid.');
            }

            $amountDue = (float) $installment->amount_due;
            $amountPaid = (float) $installment->amount_paid;
            $paymentAmount = (float) $validated['amount'];

            $remainingBalance = round(
                $amountDue - $amountPaid,
                2
            );

            if ($remainingBalance <= 0) {
                abort(422, 'This installment has no remaining balance.');
            }

            if ($paymentAmount > $remainingBalance) {
                abort(
                    422,
                    'Payment exceeds the remaining installment balance of ' .
                    number_format($remainingBalance, 2) . '.'
                );
            }

            // Create repayment transaction.
            $repayment = LoanRepayment::create([
                'loan_installment_id' => $installment->id,
                'amount' => $paymentAmount,
                'payment_date' => $validated['payment_date'],
                'payment_method' => $validated['payment_method'],
                'wallet_provider' => $validated['payment_method'] === 'online_transfer'
                    ? $validated['wallet_provider']
                    : null,
                'reference_no' => $validated['reference_no'] ?? null,
                'remarks' => $validated['remarks'] ?? null,
                //'received_by' => auth()->id(),
            ]);

            // Update installment paid amount.
            $newAmountPaid = round(
                $amountPaid + $paymentAmount,
                2
            );

            $newBalance = round(
                $amountDue - $newAmountPaid,
                2
            );

            $status = $newBalance <= 0
                ? 'paid'
                : (
                    $installment->due_date->lt(today())
                        ? 'overdue'
                        : 'partial'
                );

            $installment->update([
                'amount_paid' => $newAmountPaid,
                'status' => $status,
            ]);

            return $repayment->load([
                'installment.loanRequest.employee',
                'receivedBy',
            ]);
        });

        return response()->json([
            'message' => 'Loan repayment recorded successfully.',
            'data' => $repayment,
        ], 201);
    }
}