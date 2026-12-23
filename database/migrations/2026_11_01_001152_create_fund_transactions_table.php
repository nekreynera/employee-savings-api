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
    Schema::create('fund_transactions', function (Blueprint $table) {
        $table->id();

        $table->date('transaction_date');

        $table->string('transaction_type');
        // contribution
        // loan_disbursement
        // loan_repayment
        // expense
        // adjustment

        $table->string('direction');
        // inflow, outflow

        $table->decimal('amount', 14, 2);

        $table->string('reference_type')->nullable();
        $table->unsignedBigInteger('reference_id')->nullable();

        $table->string('description')->nullable();

        $table->foreignId('created_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();

        $table->timestamps();

        $table->index('transaction_date');
        $table->index(['reference_type', 'reference_id']);
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fund_transactions');
    }
};
