<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class FormulationFormulaIngredient extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'min_inclusion' => 'float',
        'max_inclusion' => 'float',
        'inclusion_percent' => 'float',
    ];

    public function rawMaterial()
    {
        return $this->belongsTo(FormulationRawMaterial::class, 'raw_material_id');
    }
}
