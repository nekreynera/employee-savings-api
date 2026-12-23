<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContributionBatch extends Model
{
    protected $fillable = [
        'batch_code',
        'period_label',
        'payroll_date',
        'status',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'payroll_date' => 'date',
        ];
    }

    public function contributions(): HasMany
    {
        return $this->hasMany(Contribution::class);
    }
}