<?php

return [
    'criteria' => [
        'education_score' => [
            'label' => 'Education & Qualification',
            'description' => 'Relevant degree, certifications and academic background',
            'max' => 10,
        ],
        'experience_score' => [
            'label' => 'Relevant Work Experience',
            'description' => 'Experience related to the position and industry',
            'max' => 15,
        ],
        'technical_skills_score' => [
            'label' => 'Technical/Job Skills',
            'description' => 'Required technical knowledge and practical capability',
            'max' => 20,
        ],
        'communication_score' => [
            'label' => 'Communication Skills',
            'description' => 'Verbal, written, listening and presentation skills',
            'max' => 10,
        ],
        'interview_performance_score' => [
            'label' => 'Interview Performance',
            'description' => 'Answer quality, confidence, clarity and professionalism',
            'max' => 10,
        ],
        'practical_test_score' => [
            'label' => 'Practical Test/Assignment',
            'description' => 'Accuracy, completion time, approach and code/work quality',
            'max' => 15,
        ],
        'problem_solving_score' => [
            'label' => 'Problem-Solving Ability',
            'description' => 'Logical thinking, decision-making and creativity',
            'max' => 5,
        ],
        'cultural_fit_score' => [
            'label' => 'Cultural & Team Fit',
            'description' => 'Teamwork, attitude and alignment with company values',
            'max' => 5,
        ],
        'stability_score' => [
            'label' => 'Stability & Career History',
            'description' => 'Job tenure, employment gaps and reasons for leaving',
            'max' => 5,
        ],
        'salary_availability_score' => [
            'label' => 'Salary & Availability',
            'description' => 'Budget fit, notice period and joining availability',
            'max' => 5,
        ],
    ],

    'total_points' => 100,

    'recommendations' => [
        ['min' => 85, 'max' => 100, 'label' => 'Highly Recommended', 'class' => 'success'],
        ['min' => 70, 'max' => 84, 'label' => 'Recommended', 'class' => 'primary'],
        ['min' => 55, 'max' => 69, 'label' => 'Consider/Hold', 'class' => 'warning'],
        ['min' => 40, 'max' => 54, 'label' => 'Not Recommended', 'class' => 'danger'],
        ['min' => 0, 'max' => 39, 'label' => 'Reject', 'class' => 'danger'],
    ],

    'mandatory_checks' => [
        'identity_verification' => 'Identity and address verification',
        'employment_verification' => 'Previous employment verification',
        'education_verification' => 'Educational-document verification',
        'reference_check' => 'Reference check',
        'background_check' => 'Criminal/background check (where legally appropriate)',
        'notice_salary_confirmation' => 'Notice period and expected salary confirmation',
        'conflict_of_interest' => 'Conflict of interest',
        'eligibility_to_work' => 'Eligibility to work',
    ],

    'check_statuses' => [
        'pending' => 'Pending',
        'verified' => 'Verified',
        'failed' => 'Failed',
        'na' => 'Not Applicable',
    ],

    'suggested_stages' => [
        'Resume Screening',
        'HR Screening Call',
        'Technical/Functional Interview',
        'Practical Assignment',
        'Managerial Interview',
        'Final HR & Salary Discussion',
        'Background Verification',
        'Offer / Joining / Rejection',
    ],
];
