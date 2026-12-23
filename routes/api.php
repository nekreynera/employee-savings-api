
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ContributionController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\LoanPaymentController;


use App\Http\Controllers\Api\AuthController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    
// Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Employees
   

    // Contributions
    Route::get('/contributions', [ContributionController::class, 'index']);
    Route::post('/contributions', [ContributionController::class, 'store']);

    //Loans
    Route::get('/loans', [LoanController::class, 'index']);
    Route::post('/loans', [LoanController::class, 'store']);

    Route::patch('/loans/{loanRequest}/approve', [LoanController::class, 'approve']);
    Route::patch('/loans/{loanRequest}/reject', [LoanController::class, 'reject']);
    Route::patch('/loans/{loanRequest}/cancel', [LoanController::class, 'cancel']);

    //Loan payment
    Route::get('/loan-payments', [LoanPaymentController::class, 'index']);
    Route::get('/loan-payments/{id}', [LoanPaymentController::class, 'show']);
    Route::post('/loan-payments', [LoanPaymentController::class, 'store']);
    

    // Flexible Loan Repayments
    Route::post(
        '/loans/{loanRequest}/repayments',
        [LoanPaymentController::class, 'storeFlexibleRepayment']
    );


});


    Route::get('/employees/options', [EmployeeController::class, 'employeeOptions']);
    Route::get('/employees/options2', [EmployeeController::class, 'employeeOptions2']);
    Route::apiResource('employees', EmployeeController::class);
  