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
    Schema::create('contributions', function (Blueprint $table) {
        $table->id();

        $table->foreignId('employee_id')
            ->constrained()
            ->restrictOnDelete();

        $table->foreignId('contribution_batch_id')
            ->nullable()
            ->constrained()
            ->nullOnDelete();

        $table->decimal('amount', 12, 2);

        $table->date('contribution_date');

        $table->string('reference_no')->nullable();

        $table->string('status')->default('posted');
        // posted, reversed

        $table->foreignId('created_by')
            ->nullable()
            ->constrained('users')
            ->nullOnDelete();

        $table->timestamps();

        $table->unique(
            ['contribution_batch_id', 'employee_id'],
            'unique_employee_contribution_batch'
        );
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contributions');
    }
};
