<?php

namespace Modules\Essentials\Entities;

use Illuminate\Database\Eloquent\Model;

class CompanyPolicy extends Model
{
    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'essentials_company_policies';

    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = ['id'];

    /**
     * Get the business that owns the policy.
     */
    public function business()
    {
        return $this->belongsTo(\App\Business::class, 'business_id');
    }

    /**
     * Get the user who uploaded the policy.
     */
    public function uploadedBy()
    {
        return $this->belongsTo(\App\User::class, 'uploaded_by');
    }
}
