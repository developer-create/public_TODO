<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationNutrient extends Model
{
    protected $guarded = ['id'];

    public function group()
    {
        return $this->belongsTo(FormulationNutrientGroup::class, 'nutrient_group_id');
    }

    public function unit()
    {
        return $this->belongsTo(FormulationUnit::class, 'unit_id');
    }
}
