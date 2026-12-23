<?php

namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Contribution;
use App\Models\FundTransaction;
use App\Models\LoanRequest;
use App\Models\LoanRepayment;
use Carbon\Carbon;


use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    public function index()
    {
        // Employees
        $totalEmployees = Employee::where('status', 'active')
            ->count();

        // Contributions
        $totalContributions = Contribution::where('status', 'posted')
            ->sum('amount');

        // Fund transactions
        $totalInflow = FundTransaction::where('direction', 'inflow')
            ->sum('amount');

        $totalOutflow = FundTransaction::where('direction', 'outflow')
            ->sum('amount');

        $availableFunds = $totalInflow - $totalOutflow;

        // Released loans with outstanding principal
        $releasedLoans = LoanRequest::whereNotNull('released_at');

        $activeReleasedLoans = (clone $releasedLoans)
            ->where('outstanding_principal', '>', 0);

        // Loan portfolio
        $outstandingLoans = (clone $activeReleasedLoans)
            ->sum('outstanding_principal');

        $outstandingInterest = (clone $activeReleasedLoans)
            ->sum('accrued_interest');

        $activeLoans = (clone $activeReleasedLoans)
            ->count();

        // Loan repayments
        $totalPrincipalCollected = LoanRepayment::sum('principal_paid');

        $totalInterestCollected = LoanRepayment::sum('interest_paid');

        // Loan application statuses
        $pendingApplications = LoanRequest::where('status', 'pending')
            ->count();

        $approvedLoans = LoanRequest::where('status', 'approved')
            ->count();

        $fullyPaidLoans = LoanRequest::whereNotNull('released_at')
            ->where('outstanding_principal', '<=', 0)
            ->count();

        // Recent fund transactions
        $recentTransactions = FundTransaction::latest()
            ->limit(6)
            ->get();


        // =========================================
        // RECENT LOAN ACTIVITIES
        // =========================================

        $loanActivities = collect();

        // Loan application activities
        $loanRequests = LoanRequest::with('employee')
            ->latest()
            ->limit(2)
            ->get();

        foreach ($loanRequests as $loan) {

            $borrowerName = $loan->applicant_name
                ?: 'Employee #' . $loan->employee_id;

            // Application submitted
            if ($loan->created_at) {
                $loanActivities->push([
                    'id' => 'application-' . $loan->id,
                    'created_at' => $loan->created_at,
                    'applicant_name' => $borrowerName,
                    'activity_type' => 'Application Submitted',
                    'description' => 'Loan application for ' .
                        number_format((float) $loan->loan_amount, 2),
                ]);
            }

            // Application reviewed
            if ($loan->reviewed_at) {

                $activityType = match ($loan->status) {
                    'approved' => 'Loan Approved',
                    'rejected' => 'Loan Rejected',
                    default => 'Application Reviewed',
                };

                $loanActivities->push([
                    'id' => 'review-' . $loan->id,
                    'created_at' => $loan->reviewed_at,
                    'applicant_name' => $borrowerName,
                    'activity_type' => $activityType,
                    'description' => $loan->remarks ?: 'Loan application reviewed.',
                ]);
            }

            // Loan released
            if ($loan->released_at) {
                $loanActivities->push([
                    'id' => 'release-' . $loan->id,
                    'created_at' => $loan->released_at,
                    'applicant_name' => $borrowerName,
                    'activity_type' => 'Loan Released',
                    'description' => 'Loan amount released: ' .
                        number_format((float) $loan->loan_amount, 2),
                ]);
            }
        }

        // Loan repayment activities
        $repayments = LoanRepayment::with('loanRequest')
            ->latest('payment_date')
            ->limit(20)
            ->get();

        foreach ($repayments as $repayment) {

            $loan = $repayment->loanRequest;

            $borrowerName = $loan?->applicant_name
                ?: 'Employee #' . ($loan?->employee_id ?? 'Unknown');

            $loanActivities->push([
                'id' => 'repayment-' . $repayment->id,
                'created_at' => $repayment->payment_date,
                'applicant_name' => $borrowerName,
                'activity_type' => 'Loan Repayment',
                'description' => 'Payment received: ' .
                    number_format((float) $repayment->amount, 2) .
                    ' | Principal: ' .
                    number_format((float) $repayment->principal_paid, 2) .
                    ' | Interest: ' .
                    number_format((float) $repayment->interest_paid, 2),
            ]);
        }

        // Latest 10 activities
        $recentLoanActivities = $loanActivities
            ->sortByDesc('created_at')
            ->take(6)
            ->values();


        // =========================================
        // UPCOMING COLLECTIONS
        // =========================================

        $today = Carbon::today();
        $collectionWindow = Carbon::today()->addDays(30)->endOfDay();

        $upcomingCollections = collect();

        $activeReleasedLoans = LoanRequest::with('employee')
            ->whereNotNull('released_at')
            ->where('outstanding_principal', '>', 0)
            ->get();

        foreach ($activeReleasedLoans as $loan) {

            // Null loan term = Flexible Loan
            $isFlexible = empty($loan->loan_term);

            // Determine the next collection date
            $dueDate = $isFlexible
                ? $loan->next_interest_accrual_date
                : $loan->next_payment_date;

            if (!$dueDate) {
                continue;
            }

            $dueDate = Carbon::parse($dueDate)->startOfDay();

            // Include overdue collections and collections due
            // within the next 30 days.
            if ($dueDate->gt($collectionWindow)) {
                continue;
            }

            // Calculate expected collection amount
            if ($isFlexible) {

                // Next monthly interest based on outstanding principal
                $nextInterest = (float) $loan->outstanding_principal
                    * ((float) $loan->interest_rate / 100);

                // Include previously accrued unpaid interest
                $expectedAmount = (float) $loan->accrued_interest
                    + $nextInterest;

                $collectionType = 'Flexible Loan Interest';

            } else {

                $expectedAmount = (float) $loan->monthly_installment;

                $collectionType = 'Loan Installment';
            }

            // Determine collection status
            $collectionStatus = $dueDate->lt($today)
                ? 'overdue'
                : ($dueDate->equalTo($today) ? 'due' : 'upcoming');

            $borrowerName = $loan->applicant_name
                ?: trim(implode(' ', array_filter([
                    $loan->employee?->first_name,
                    $loan->employee?->middle_name,
                    $loan->employee?->last_name,
                    $loan->employee?->suffix,
                ]))) ?: 'Employee #' . $loan->employee_id;

            $upcomingCollections->push([
                'id' => 'loan-' . $loan->id,
                'loan_request_id' => $loan->id,
                'applicant_name' => $borrowerName,
                'employee_name' => $loan->employee?->name,
                'collection_type' => $collectionType,
                'due_date' => $dueDate->toDateString(),
                'amount' => round($expectedAmount, 2),
                'status' => $collectionStatus,
            ]);
        }

        // Earliest collection dates first
        $upcomingCollections = $upcomingCollections
            ->sortBy('due_date')
            ->take(10)
            ->values();


            


        return response()->json([
            'summary' => [
                'total_employees' => $totalEmployees,
                'total_contributions' => $totalContributions,

                'total_inflow' => $totalInflow,
                'total_outflow' => $totalOutflow,
                'available_funds' => $availableFunds,

                'outstanding_loans' => $outstandingLoans,
                'outstanding_interest' => $outstandingInterest,
                'active_loans' => $activeLoans,

                'principal_collected' => $totalPrincipalCollected,
                'interest_collected' => $totalInterestCollected,

                'pending_applications' => $pendingApplications,
                'approved_loans' => $approvedLoans,
                'fully_paid_loans' => $fullyPaidLoans,
            ],

            'recent_transactions' => $recentTransactions,
            'recent_loan_activities' => $recentLoanActivities,
            'upcoming_collections' => $upcomingCollections,
            
        ]);
    }
}