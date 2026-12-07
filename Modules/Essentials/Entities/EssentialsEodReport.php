<?php

namespace Modules\Essentials\Entities;

use App\User;
use Illuminate\Database\Eloquent\Model;

class EssentialsEodReport extends Model
{
    protected $table = 'essentials_eod_reports';

    protected $guarded = ['id'];

    protected $casts = [
        'summary_json' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
