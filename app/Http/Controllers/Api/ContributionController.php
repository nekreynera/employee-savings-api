<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Contribution;
use App\Models\Employee;
use App\Models\FundTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ContributionController extends Controller
{
    
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = Contribution::with(
                'employee:id,employee_no,first_name,middle_name,last_name,suffix'
            )
            ->when($request->employee_id, fn ($query, $id) =>
                $query->where('employee_id', $id)
            )
            ->when($request->date_from, fn ($query, $date) =>
                $query->whereDate('contribution_date', '>=', $date)
            )
            ->when($request->date_to, fn ($query, $date) =>
                $query->whereDate('contribution_date', '<=', $date)
            )
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference_no', 'LIKE', "%{$search}%")
                        ->orWhereHas('employee', function ($employeeQuery) use ($search) {
                            $employeeQuery->where('employee_no', 'LIKE', "%{$search}%")
                                ->orWhere('first_name', 'LIKE', "%{$search}%")
                                ->orWhere('last_name', 'LIKE', "%{$search}%");
                        });
                });
            })
            ->where('status', 'posted');

        // Calculate total across all matching records
        $totalCollected = (clone $query)->sum('amount');

        // Paginate the records
        $contributions = $query
            ->latest('contribution_date')
            ->paginate(15);

        return response()->json([
            'data' => $contributions->items(),
            'current_page' => $contributions->currentPage(),
            'last_page' => $contributions->lastPage(),
            'per_page' => $contributions->perPage(),
            'total' => $contributions->total(),
            'total_collected' => $totalCollected,
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'contribution_batch_id' => 'nullable|exists:contribution_batches,id',
            'amount' => 'required|numeric|gt:0',
            'contribution_date' => 'required|date',
            'reference_no' => 'nullable|string|max:255',
            'payment_method' => 'required|in:cash,online_transfer',
            'wallet_provider' => 'nullable|required_if:payment_method,online_transfer|in:Bank Transfer,GCash,Maya',
        ]);

        $employee = Employee::findOrFail($validated['employee_id']);

        if ($employee->status !== 'active') {
            return response()->json([
                'message' => 'Cannot record contributions for inactive employees.',
            ], 422);
        }

        if (!empty($validated['contribution_batch_id'])) {
            $batchExists = Contribution::where(
                'contribution_batch_id',
                $validated['contribution_batch_id']
            )->where('employee_id', $employee->id)->exists();

            if ($batchExists) {
                return response()->json([
                    'message' => 'Employee already has a contribution in this batch.',
                ], 422);
            }
        }

        $contribution = DB::transaction(function () use ($validated,$employee) {

           $contribution = Contribution::create([
                ...$validated,
                'status' => 'posted',
                'created_by' => auth()->id(),
            ]);

            FundTransaction::create([
                'transaction_date' => $validated['contribution_date'],
                'transaction_type' => 'contribution',
                'direction' => 'inflow',
                'amount' => $validated['amount'],
                'reference_type' => 'contribution',
                'reference_id' => $contribution->id,
                'description' => 'Employee savings contribution - ' . trim("{$employee->first_name} {$employee->middle_name} {$employee->last_name} {$employee->suffix}"),
                'created_by' => auth()->id(),
            ]);

            return $contribution;
        });

        return response()->json([
            'message' => 'Contribution successfully recorded.',
            'data' => $contribution->load('employee'),
        ], 201);
    }
}
