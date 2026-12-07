<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationFormula extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'nutrient_totals' => 'array',
        'formulation_result' => 'array',
        'production_weight_kg' => 'float',
        'calculated_cost_per_unit' => 'float',
    ];

    public function animalGroup()
    {
        return $this->belongsTo(FormulationAnimalGroup::class, 'animal_group_id');
    }

    public function ingredients()
    {
        return $this->hasMany(FormulationFormulaIngredient::class, 'formula_id')->orderBy('sort_order');
    }

    public function constraints()
    {
        return $this->hasMany(FormulationFormulaConstraint::class, 'formula_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
