<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithTitle;

class CandidatesImportTemplateExport implements FromArray, WithTitle
{
    public function array(): array
    {
        return [
            [
                'Job Opening',
                'First Name',
                'Last Name',
                'Email',
                'Mobile',
                'Current Location',
                'Total Experience',
                'Current Company',
                'Current Salary',
                'Expected Salary',
                'Notice Period',
                'Skills',
                'LinkedIn URL',
                'Portfolio URL',
                'Cover Letter / Remarks',
                'Stage',
                'Applied Date',
                'Offer Date',
                'Joining Date',
            ],
            [
                'Sales Executive',
                'Rahul',
                'Sharma',
                'rahul@example.com',
                '9876543210',
                'Indore',
                '3 Years',
                'ABC Pvt Ltd',
                '25000',
                '35000',
                '30 Days',
                'Sales, Communication',
                '',
                '',
                'Interested in field sales role',
                'Offered',
                '15/07/2026',
                '20/07/2026',
                '01/08/2026',
            ],
        ];
    }

    public function title(): string
    {
        return 'Candidates Import';
    }
}
