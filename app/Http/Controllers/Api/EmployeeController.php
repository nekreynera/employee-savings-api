<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Contribution;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $year = $request->input('year', now()->year);

        // Get employees with total posted contributions
        $employees = Employee::query()
            ->withSum([
                'contributions as total_contributions' => function ($query) {
                    $query->where('status', 'posted');
                }
            ], 'amount')
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('employee_no', 'like', "%{$search}%")
                        ->orWhere('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%");
                });
            })
            ->when($request->status, function ($query, $status) {
                $query->where('status', $status);
            })
            ->orderBy('last_name')
            ->paginate(10);

        // Get employee IDs from the current page
        $employeeIds = $employees->getCollection()->pluck('id');

        // Retrieve actual contribution records for the selected year
        $contributions = Contribution::query()
            ->whereIn('employee_id', $employeeIds)
            ->where('status', 'posted')
            ->whereYear('contribution_date', $year)
            ->get([
                'id',
                'employee_id',
                'amount',
                'contribution_date',
                'reference_no',
                'payment_method',
                'payment_reference',
                'wallet_provider',
                'status',
                'hasAttachedFile',
                'created_at'
            ])
            ->groupBy('employee_id')
            ->map(function ($employeeContributions) {
                return $employeeContributions
                    ->groupBy(function ($contribution) {
                        return $contribution->contribution_date->month;
                    })
                    ->map(function ($monthlyContributions) {
                        return $monthlyContributions
                            ->groupBy(function ($contribution) {
                                return $contribution->contribution_date->day <= 15
                                    ? 1
                                    : 2;
                            });
                    });
            });

        // Attach monthly contribution details to each employee
        $employees->getCollection()->each(function ($employee) use ($contributions) {

            $monthly = [];

            // Initialize all months and periods
            for ($month = 1; $month <= 12; $month++) {
                $monthly[$month] = [
                    1 => [
                        'paid' => false,
                        'contributions' => [],
                    ],
                    2 => [
                        'paid' => false,
                        'contributions' => [],
                    ],
                ];
            }

            // Get this employee's contribution records
            $employeeContributions = $contributions->get(
                $employee->id,
                collect()
            );

            // Populate the corresponding month and period
            foreach ($employeeContributions as $month => $periods) {
                foreach ($periods as $period => $records) {

                    $monthly[$month][$period] = [
                        'paid' => $records->isNotEmpty(),

                        'contributions' => $records->map(function ($contribution) {
                            return [
                                'id' => $contribution->id,
                                'amount' => $contribution->amount,
                                'contribution_date' => $contribution->contribution_date
                                    ->format('Y-m-d'),
                                'reference_no' => $contribution->reference_no,
                                'payment_method' => $contribution->payment_method,
                                'payment_reference' => $contribution->payment_reference,
                                'wallet_provider' => $contribution->wallet_provider,
                                'hasAttachedFile' => (bool) $contribution->hasAttachedFile,
                                'status' => $contribution->status,
                                'created_at' => $contribution->created_at,
                            ];
                        })->values()->all(),
                    ];
                }
            }

            $employee->monthly_contributions = $monthly;

            $employee->append('full_name');
        });

        return response()->json($employees);
    }

    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_no' => [
                'required',
                'string',
                'max:50',
                'unique:employees,employee_no',
            ],
            'first_name' => 'required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'required|string|max:100',
            'suffix' => 'nullable|string|max:20',

            'email' => [
                'nullable',
                'email',
                'max:255',
                'unique:employees,email',
            ],

            'contact_number' => 'nullable|string|max:30',
            'department' => 'nullable|string|max:150',
            'position' => 'nullable|string|max:150',
            'date_hired' => 'nullable|date',
            'contribution_amount' => 'required|numeric|min:0|max:9999999999.99',
            'status' => 'required|in:active,inactive',
        ]);

        $employee = Employee::create($validated);

        return response()->json([
            'message' => 'Employee registered successfully.',
            'data' => $employee->append('full_name'),
        ], 201);
    }


   
    
   public function show(Employee $employee)
    {
        $employee->load([
            'contributions' => fn ($query) =>
                $query->where('status', 'posted')
                    ->latest('contribution_date'),

            'loanRequests' => fn ($query) =>
                $query->with([
                    'employee',

                    // Fixed-term loan installments and repayments
                    'installments' => fn ($installmentQuery) =>
                        $installmentQuery
                            ->with('repayments')
                            ->orderBy('installment_no'),

                    // Flexible loan repayments
                    'repayments' => fn ($repaymentQuery) =>
                        $repaymentQuery
                            ->orderBy('payment_date')
                            ->orderBy('id'),

                    // Flexible loan interest accrual history
                    'interestAccruals' => fn ($accrualQuery) =>
                        $accrualQuery
                            ->orderBy('accrual_date')
                            ->orderBy('id'),
                ])
                ->latest(),
        ]);

        // Append borrower_name to every loan request
        $employee->loanRequests->each(function ($loan) {
            $loan->append('borrower_name');
        });

        $employee->loadSum([
            'contributions as total_contributions' =>
                fn ($query) => $query->where('status', 'posted'),
        ], 'amount');

        $employee->loadCount([
            'contributions as total_contribution_transactions' =>
                fn ($query) => $query->where('status', 'posted'),
        ]);

        return response()->json([
            'data' => $employee->append('full_name'),
        ]);
    }



    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'employee_no' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('employees')->ignore($employee->id),
            ],
            'first_name' => 'sometimes|required|string|max:100',
            'middle_name' => 'nullable|string|max:100',
            'last_name' => 'sometimes|required|string|max:100',
            'suffix' => 'nullable|string|max:20',
            'email' => [
                'nullable',
                'email',
                Rule::unique('employees')->ignore($employee->id),
            ],
            'contact_no' => 'nullable|string|max:30',
            'department' => 'nullable|string|max:150',
            'position' => 'nullable|string|max:150',
            'date_hired' => 'nullable|date',
            'contribution_amount' => 'sometimes|required|numeric|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        $employee->update($validated);

        return response()->json([
            'message' => 'Employee successfully updated.',
            'data' => $employee->fresh()->append('full_name'),
        ]);
    }

    public function destroy(Employee $employee)
    {
        $employee->delete();

        return response()->json([
            'message' => 'Employee successfully archived.',
        ]);
    }

    public function employeeOptions()
    {
        return response()->json(
            Employee::where('status', 'active')
                ->orderBy('last_name')
                ->get([
                    'id',
                    'employee_no',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'suffix',
                    'status',
                    'contribution_amount',
                ])
        );
    }

     public function employeeOptions2()
{
    $employees = Employee::where('status', 'active')
        ->orderBy('last_name')
        ->get([
            'id',
            'employee_no',
            'first_name',
            'middle_name',
            'last_name',
            'suffix',
            'contact_no',
            'status',
            'contribution_amount',
        ]);

    return response()->json(
        $employees->map(function ($employee) {
            return [
                'id' => $employee->id,
                'employee_no' => $employee->employee_no,
                'full_name' => $employee->full_name,
                'contact_number' => $employee->contact_no,
                'status' => $employee->status,
                'contribution_amount' => $employee->contribution_amount,
            ];
        })
    );
}
}
