<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationFormulaConstraint extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'min_value' => 'float',
        'max_value' => 'float',
    ];

    public function nutrient()
    {
        return $this->belongsTo(FormulationNutrient::class, 'nutrient_id');
    }
}
