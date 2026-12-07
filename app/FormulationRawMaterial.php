<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationRawMaterial extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'nutrient_profile' => 'array',
        'is_available' => 'boolean',
        'price_per_unit' => 'float',
        'min_inclusion' => 'float',
        'max_inclusion' => 'float',
    ];
}
