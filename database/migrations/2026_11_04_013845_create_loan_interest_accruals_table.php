<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('loan_interest_accruals', function (Blueprint $table) {
            $table->id();

            $table->foreignId('loan_request_id')
                ->constrained('loan_requests')
                ->cascadeOnDelete();

            $table->date('period_start');
            $table->date('period_end');
            $table->date('accrual_date');

            $table->decimal('principal_balance', 12, 2);
            $table->decimal('interest_rate', 5, 2);
            $table->decimal('interest_amount', 12, 2);

            $table->timestamps();

            $table->unique(
                ['loan_request_id', 'period_start', 'period_end'],
                'loan_interest_period_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_interest_accruals');
    }
};
