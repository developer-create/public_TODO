<?php

namespace Modules\Essentials\Entities;

use Illuminate\Database\Eloquent\Model;

class EssentialsKpiDailyLog extends Model
{
    protected $table = 'essentials_kpi_daily_logs';

    protected $guarded = ['id'];

    public function kraKpi()
    {
        return $this->belongsTo(EssentialsDesignationKra::class, 'kra_kpi_id');
    }
}
