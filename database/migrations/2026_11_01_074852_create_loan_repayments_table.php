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
       Schema::create('loan_repayments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('loan_installment_id')
                ->constrained('loan_installments')
                ->cascadeOnDelete();

            $table->decimal('amount', 12, 2);

            $table->date('payment_date');

            $table->enum('payment_method', [
                'cash',
                'online_transfer',
            ]);

            $table->string('wallet_provider')->nullable();

            $table->string('reference_no')->nullable();

            $table->text('remarks')->nullable();

            $table->foreignId('received_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index('payment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_repayments');
    }
};
