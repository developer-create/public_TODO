<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationUnit extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
