<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ExpenseProject extends Model
{
    protected $guarded = ['id'];

    public static function forDropdown($business_id, $prepend_none = true)
    {
        $projects = static::where('business_id', $business_id)
            ->where('is_active', 1)
            ->orderBy('name')
            ->pluck('name', 'id');

        if ($prepend_none) {
            return ['' => __('messages.please_select')] + $projects->toArray();
        }

        return $projects;
    }

    public static function expenseStatusDropdown()
    {
        return [
            '' => __('messages.please_select'),
            'requested' => __('expense.status_requested'),
            'approved' => __('expense.status_approved'),
        ];
    }
}
