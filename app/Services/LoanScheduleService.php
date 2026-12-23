<?php

namespace App\Services;

use Carbon\Carbon;

class LoanScheduleService
{
    public function firstPaymentDate(
        Carbon $releaseDate,
        string $scheduleType
    ): Carbon {
        $minimumDate = $releaseDate->copy()->addMonthNoOverflow();

        if ($scheduleType === 'release_date') {
            return $minimumDate;
        }

        $day = match ($scheduleType) {
            'salary_period_10' => 10,
            'salary_period_25' => 25,
            default => throw new \InvalidArgumentException(
                'Invalid payment schedule.'
            ),
        };

        $candidate = $minimumDate->copy()
            ->startOfMonth()
            ->day($day);

        if ($candidate->lt($minimumDate)) {
            $candidate->addMonthNoOverflow()
                ->startOfMonth()
                ->day($day);
        }

        return $candidate;
    }

    public function nextPaymentDate(
        Carbon $currentDueDate,
        string $scheduleType
    ): Carbon {
        if ($scheduleType === 'release_date') {
            return $currentDueDate->copy()->addMonthNoOverflow();
        }

        $day = $scheduleType === 'salary_period_10' ? 10 : 25;

        return $currentDueDate
            ->copy()
            ->addMonthNoOverflow()
            ->startOfMonth()
            ->day($day);
    }
}