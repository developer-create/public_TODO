<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ChecklistTrackerEntry extends Model
{
    protected $table = 'checklist_tracker_entries';

    protected $guarded = ['id'];

    protected $casts = [
        'entry_date' => 'date',
        'qty_opening' => 'float',
        'qty_added' => 'float',
        'qty_used' => 'float',
        'qty_closing' => 'float',
        'amount' => 'float',
        'meta' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
