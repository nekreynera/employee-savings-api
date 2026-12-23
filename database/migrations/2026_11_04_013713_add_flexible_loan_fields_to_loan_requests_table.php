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
        Schema::table('loan_requests', function (Blueprint $table) {
            $table->unsignedInteger('loan_term')
                ->nullable()
                ->change();

            $table->date('released_at')->nullable();
            $table->date('next_payment_date')->nullable();
            $table->date('next_interest_accrual_date')->nullable();

            $table->decimal('outstanding_principal', 12, 2)
                ->default(0);

            $table->decimal('accrued_interest', 12, 2)
                ->default(0);
        });
    }
    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('loan_requests', function (Blueprint $table) {
            //
        });
    }
};
