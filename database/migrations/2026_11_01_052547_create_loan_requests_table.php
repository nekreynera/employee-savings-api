<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('loan_requests', function (Blueprint $table) {
            $table->id();

            // Employee information
            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();

            // Loan application details
            $table->decimal('loan_amount', 12, 2);
            $table->unsignedInteger('loan_term'); // Number of months
            $table->decimal('interest_rate', 5, 2);

            // Computed amounts at application time
            $table->decimal('total_interest', 12, 2);
            $table->decimal('total_payable', 12, 2);
            $table->decimal('monthly_installment', 12, 2);

            $table->text('loan_purpose');

            // Application status
            $table->enum('status', [
                'pending',
                'approved',
                'rejected',
                'cancelled',
            ])->default('pending');

            // Approval/rejection information
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('remarks')->nullable();

            $table->timestamps();

            $table->index(['employee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_requests');
    }
};
