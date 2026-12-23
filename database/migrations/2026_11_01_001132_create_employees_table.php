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
    Schema::create('employees', function (Blueprint $table) {
        $table->id();

        $table->string('employee_no')->unique();

        $table->string('first_name');
        $table->string('middle_name')->nullable();
        $table->string('last_name');
        $table->string('suffix')->nullable();

        $table->string('email')->nullable()->unique();
        $table->string('contact_no')->nullable();

        $table->string('department')->nullable();
        $table->string('position')->nullable();

        $table->date('date_hired')->nullable();

        // Configurable contribution per salary period
        $table->decimal('contribution_amount', 12, 2)->default(0);

        $table->string('status')->default('active');

        $table->timestamps();
        $table->softDeletes();
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
