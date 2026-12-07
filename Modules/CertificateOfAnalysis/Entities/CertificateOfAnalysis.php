<?php

namespace Modules\CertificateOfAnalysis\Entities;

use App\User;
use Illuminate\Database\Eloquent\Model;

class CertificateOfAnalysis extends Model
{
    protected $table = 'certificate_of_analyses';

    protected $fillable = [
        'business_id',
        'created_by',
        'company_name',
        'document_title',
        'product_name',
        'batch_no',
        'report_no',
        'report_date',
        'key_results',
        'verification_url',
        'footer_authorized_line',
    ];

    protected $casts = [
        'report_date' => 'date',
        'key_results' => 'array',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Normalized rows for display (always at least one empty row in forms if empty).
     */
    public function keyResultsRows(): array
    {
        $rows = $this->key_results;
        if (! is_array($rows) || count($rows) === 0) {
            return [
                ['parameter' => '', 'specification' => '', 'result' => ''],
            ];
        }

        return array_values($rows);
    }
}
