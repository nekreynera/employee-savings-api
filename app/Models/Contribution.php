<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contribution extends Model
{
        protected $fillable = [
            'employee_id',
            'contribution_batch_id',
            'amount',
            'contribution_date',
            'reference_no',
            'payment_method',
            'payment_reference',
            'wallet_provider',
            'status',
            'created_by',
            'hasAttachedFile'
        ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'contribution_date' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(
            ContributionBatch::class,
            'contribution_batch_id'
        );
    }
}
