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
    Schema::create('contribution_batches', function (Blueprint $table) {
        $table->id();

        $table->string('batch_code')->unique();
        $table->string('period_label')->nullable();

        $table->date('payroll_date');

        $table->string('status')->default('draft');
        // draft, posted, cancelled

        $table->foreignId('created_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();

        $table->timestamps();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contribution_batches');
    }
};
