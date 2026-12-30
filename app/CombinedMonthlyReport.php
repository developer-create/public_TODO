<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class CombinedMonthlyReport extends Model
{
    protected $table = 'combined_monthly_reports';

    protected $guarded = ['id'];

    protected $casts = [
        'numeric_value' => 'float',
    ];

    public function updatedByUser()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
