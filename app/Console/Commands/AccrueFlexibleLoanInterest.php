<?php

namespace App\Console\Commands;

use App\Models\LoanRequest;
use App\Services\FlexibleLoanService;
use Illuminate\Console\Command;

class AccrueFlexibleLoanInterest extends Command
{
    protected $signature = 'loans:accrue-interest';

    protected $description = 'Generate due interest for flexible loans';

    public function handle(FlexibleLoanService $service): int
    {
        $loans = LoanRequest::where('payment_schedule_type', 'release_date')
            ->where('status', 'approved')
            ->whereNotNull('released_at')
            ->get();

        $totalCreated = 0;

        foreach ($loans as $loan) {
            $created = $service->accrueDueInterest($loan);

            $totalCreated += $created;
        }

        $this->info(
            "Interest accrual completed. {$totalCreated} new records created."
        );

        return self::SUCCESS;
    }
}