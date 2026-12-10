<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Tutorial extends Model
{
    protected $guarded = ['id'];

    public function creator()
    {
        return $this->belongsTo(\App\User::class, 'created_by');
    }
}
