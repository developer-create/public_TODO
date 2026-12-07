<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationNutrientGroup extends Model
{
    protected $guarded = ['id'];

    public function nutrients()
    {
        return $this->hasMany(FormulationNutrient::class, 'nutrient_group_id');
    }
}
