<?php

/* Employee-specific daily report layouts based on the supplied Word templates. */
$ido = [
    'key' => 'ido_tasks',
    'title' => 'UPDATE FROM I-DO (Auto Fetch)',
    'columns' => ['sr_no' => 'S. No.', 'project' => 'Project', 'task' => 'Task', 'actual' => 'Actual Work Done', 'status' => 'Status', 'task_description' => 'Task Description', 'remark' => 'Remark'],
    'rows' => array_fill(0, 4, []),
];
$management = [
    'key' => 'management_summary',
    'title' => 'DAILY MANAGEMENT SUMMARY',
    'fields' => [
        'major_achievement' => 'Major Achievement',
        'major_issue' => 'Major Issue / Challenge',
        'action_taken' => 'Action Taken',
        'support_required' => 'Support Required',
        'pending_tasks' => 'Pending Tasks',
        'tomorrow_priority' => "Tomorrow's Priority",
    ],
];

$profiles = [];
$add = static function (array $keys, array $profile) use (&$profiles): void {
    foreach ($keys as $key) {
        $profiles[$key] = $profile;
    }
};

$videoRows = [
    ['work_type' => 'Official Reels', 'daily_target' => '2', 'timeline' => '9.00 am to 11.00 am'],
    ['work_type' => 'Fan Page Reels with Trending Audio', 'daily_target' => '2', 'timeline' => '8.00 am to 9.00 am'],
    ['work_type' => 'Meme Reel', 'daily_target' => '2'],
    ['work_type' => 'Reel Voice Over', 'daily_target' => '1'],
    ['work_type' => 'Negative Reel / Documentary / Long Format / Podcast', 'daily_target' => '1'],
    ['work_type' => 'Press Conference Bite Cutting', 'daily_target' => '2'],
    ['work_type' => 'Event Based', 'daily_target' => '2'],
    ['work_type' => 'Parishad Reel', 'daily_target' => '1'],
];
$videoColumns = [
    'work_type' => 'Video / Work Type', 'daily_target' => 'Daily Target', 'timeline' => 'Time Line',
    'video_type' => 'Video Type', 'completed' => 'Completed', 'pending' => 'Pending', 'quality_remarks' => 'Quality / Remarks',
];
$videoSummary = [
    'total_targeted' => 'Total Targeted Videos', 'total_completed' => 'Total Completed Videos',
    'total_pending' => 'Total Pending Videos', 'major_project' => 'Major Video / Project Completed',
    'major_achievement' => 'Major Achievement', 'major_issue' => 'Major Issue / Delay',
    'reason_pending' => 'Reason for Pending Work', 'support_required' => 'Support Required',
    'tomorrow_priority' => "Tomorrow's Priority",
];
$videoManagement = [
    'major_achievement' => 'Major Achievement', 'major_project' => 'Major Video / Project Completed',
    'major_issue' => 'Major Issue / Challenge', 'revision_feedback' => 'Revision / Feedback Received',
    'support_required' => 'Support Required', 'pending_videos' => 'Pending Videos',
    'tomorrow_priority' => "Tomorrow's Priority",
];

$add(['janvigour', 'janvi', 'kartikmishra', 'kartik', 'shashikantrajpoot', 'shashikant', 'yasirsiddiqui', 'yasir'], [
    'title' => 'DAILY WORK REPORT – VIDEO EDITOR', 'designation' => 'Video Editor',
    'tables' => [$ido, [
        'key' => 'daily_targets', 'title' => 'DAILY TARGET VS. ACHIEVEMENT', 'columns' => $videoColumns, 'rows' => $videoRows,
    ]],
    'summaries' => [array_merge(['key' => 'work_summary', 'title' => 'DAILY WORK SUMMARY', 'fields' => $videoSummary]), array_merge(['key' => 'management_summary', 'title' => 'DAILY MANAGEMENT SUMMARY'], ['fields' => $videoManagement])],
]);

$contentTargets = [
    ['work_type' => 'Youtube Thumbnail', 'daily_target' => '2'], ['work_type' => 'Instagram Thumbnail', 'daily_target' => '3'],
    ['work_type' => 'Breaking', 'timeline' => '9.30am to 9.45am', 'daily_target' => '5'], ['work_type' => 'Whatsapp Sharing', 'daily_target' => '5'],
    ['work_type' => 'Quote Posters', 'daily_target' => '3'], ['work_type' => 'Fan Pages Posters', 'daily_target' => '3'],
    ['work_type' => 'Caption Writing (Instagram & Facebook)', 'daily_target' => '3'], ['work_type' => 'Tweet Writing', 'timeline' => '8.00 to 9.30 am', 'daily_target' => '5'],
    ['work_type' => 'Sharing Content', 'timeline' => '10.00 am to 11.00 am', 'daily_target' => '5'], ['work_type' => 'Website News – Writing & Posting', 'daily_target' => '3'],
    ['work_type' => 'Reel Script / Fan Page Reel Script / Reel Voice Over', 'daily_target' => '3'], ['work_type' => 'Press Conference Writing / Bite Cutting', 'daily_target' => '5'], ['work_type' => 'Speech Writing', 'daily_target' => '1'],
];
$monitorRows = [
    ['area' => 'News Monitoring', 'expectation' => 'Continuous monitoring of relevant news, social media and sources'],
    ['area' => 'Breaking News Response', 'expectation' => 'Immediate identification and reporting of breaking updates'],
    ['area' => 'Timely Reporting', 'expectation' => 'Content completed and posted within required timeline'],
    ['area' => 'Trend Monitoring', 'expectation' => 'Identify trending topics suitable for content'],
    ['area' => 'Source Verification', 'expectation' => 'Verify facts before publishing'],
];
$contentSummary = [
    'targeted' => 'Total Targeted Outputs', 'completed' => 'Total Completed Outputs', 'pending' => 'Total Pending Outputs',
    'major_content' => 'Major Content / News Covered', 'achievement' => 'Major Achievement', 'issue' => 'Major Issue / Delay',
    'reason_pending' => 'Reason for Pending Work', 'support' => 'Support Required', 'priority' => 'Priority for Next Working Day',
];
$add(['amiruddinansari', 'amiruddin', 'amir'], [
    'title' => 'DAILY WORK REPORT – CONTENT WRITER', 'designation' => 'Content Writer', 'tables' => [
        $ido,
        ['key' => 'daily_targets', 'title' => 'DAILY TARGET VS. ACHIEVEMENT', 'columns' => ['work_type' => 'Work / Content Type', 'timeline' => 'Time Line', 'daily_target' => 'Daily Target', 'completed' => 'Completed', 'pending' => 'Pending', 'quality_remarks' => 'Quality / Remarks'], 'rows' => $contentTargets],
        ['key' => 'timely_monitoring', 'title' => 'TIMELY REPORTING & NEWS MONITORING', 'columns' => ['area' => 'Area', 'expectation' => 'Target / Expectation', 'daily_update' => 'Daily Update', 'status' => 'Status', 'remarks' => 'Remarks'], 'rows' => $monitorRows],
    ], 'summaries' => [array_merge(['key' => 'work_summary', 'title' => 'DAILY WORK SUMMARY', 'fields' => $contentSummary]), $management],
]);

$postingRows = [
    ['work_type' => 'Official Twitter', 'timeline' => '9.30 am to 10.30 am', 'daily_target' => '6'],
    ['work_type' => 'Official Facebook', 'timeline' => '9.30 am to 10.30 am', 'daily_target' => '6'],
    ['work_type' => 'Event Scheduling – Facebook / Instagram / Twitter', 'daily_target' => '3'],
    ['work_type' => 'Reel Posting – Instagram / Facebook', 'timeline' => '2.00 am & 2.00 pm', 'daily_target' => '3'],
    ['work_type' => 'YouTube Posting', 'daily_target' => '2'], ['work_type' => 'Paid Ad Posting', 'daily_target' => '5'],
];
$postingSummary = [
    'targeted' => 'Total Targeted Posts', 'completed' => 'Total Completed Posts', 'pending' => 'Total Pending Posts',
    'campaign' => 'Major Campaign / Event Covered', 'achievement' => 'Major Achievement', 'issue' => 'Major Issue / Delay',
    'reason_pending' => 'Reason for Pending Work', 'support' => 'Support Required', 'priority' => "Tomorrow's Priority",
];
$add(['devyanipawar', 'devyani'], [
    'title' => 'DAILY WORK REPORT – POSTING EXECUTIVE', 'designation' => 'Posting Executive', 'tables' => [
        $ido,
        ['key' => 'daily_targets', 'title' => 'DAILY TARGET VS. ACHIEVEMENT', 'columns' => ['work_type' => 'Posting / Work Type', 'timeline' => 'Time Line', 'daily_target' => 'Daily Target', 'completed' => 'Completed', 'pending' => 'Pending', 'quality_remarks' => 'Quality / Remarks'], 'rows' => $postingRows],
        ['key' => 'posting_tracker', 'title' => 'TIMELY POSTING TRACKER', 'columns' => ['content' => 'Content / Post', 'required_time' => 'Required Time', 'actual_time' => 'Actual Posting Time', 'on_time' => 'On Time?', 'delay_reason' => 'Delay / Reason'], 'rows' => array_fill(0, 10, [])],
    ], 'summaries' => [array_merge(['key' => 'work_summary', 'title' => 'DAILY WORK SUMMARY', 'fields' => $postingSummary]), $management],
]);

$designRows = array_map(static function ($label, $target) { return ['work_type' => $label, 'daily_target' => (string) $target]; },
    ['YouTube Thumbnail','Instagram Thumbnail','Event Poster','Quote Poster','Breaking Poster','Fan Page Poster','Parishad Poster','Parishad Event','Parishad Thumbnail – YouTube','Parishad Thumbnail – Instagram','Negative Poster','Themes / Logo / Cover','Print Material','Moin Work'],
    [2,3,5,3,5,3,2,5,2,2,1,3,5,5]);
$designSummary = ['targeted'=>'Total Targeted Designs','completed'=>'Total Completed Designs','pending'=>'Total Pending Designs','major_project'=>'Major Project / Design Completed','achievement'=>'Major Achievement','issue'=>'Major Issue / Delay','reason_pending'=>'Reason for Pending Work','support'=>'Support Required','priority'=>"Tomorrow's Priority"];
$add(['imrankhan', 'imran'], [
    'title' => 'DAILY WORK REPORT – GRAPHIC DESIGNER', 'designation' => 'Graphic Designer', 'tables' => [
        $ido,
        ['key'=>'daily_targets','title'=>'DAILY TARGET VS. ACHIEVEMENT','columns'=>['work_type'=>'Design / Work Type','daily_target'=>'Daily Target','timeline'=>'Time Line','completed'=>'Completed','pending'=>'Pending','quality_remarks'=>'Quality / Remarks'],'rows'=>$designRows],
    ], 'summaries' => [array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$designSummary]), ['key'=>'manager_review','title'=>'MANAGER REVIEW','fields'=>['overall_performance'=>'Overall Daily Performance','quality_rating'=>'Quality Rating','manager_remarks'=>'Manager Remarks / Instructions']], $management],
]);

$mediaRows = [
    ['work_type'=>'News Research','daily_target'=>'20'], ['work_type'=>'News Selection & Prioritization','daily_target'=>'10'], ['work_type'=>'News Verification','daily_target'=>'10'],
    ['work_type'=>'Content Brief / Script Preparation','daily_target'=>'8'], ['work_type'=>'Long Video Planning','daily_target'=>'3'], ['work_type'=>'Short Content Planning','daily_target'=>'5'],
    ['work_type'=>'Thumbnail Brief & Approval','daily_target'=>'8'], ['work_type'=>'Video Title & Description SEO','daily_target'=>'8'], ['work_type'=>'Final Video Quality Check','daily_target'=>'8'],
    ['work_type'=>'Video Publishing / Scheduling','daily_target'=>'8'], ['work_type'=>'Competitor Channel Analysis','daily_target'=>'5'], ['work_type'=>'Analytics Monitoring','daily_target'=>'2'],
    ['work_type'=>'Breaking News Monitoring','daily_target'=>'Full Day'], ['work_type'=>'End-of-Day Report','daily_target'=>'1'], ['work_type'=>'Long News Videos','daily_target'=>'3'],
    ['work_type'=>'YouTube Shorts','daily_target'=>'5'], ['work_type'=>'Breaking News Videos','daily_target'=>'2'], ['work_type'=>'Live Coverage','daily_target'=>'1'],
    ['work_type'=>'Community Posts','daily_target'=>'2'], ['work_type'=>'Old Video Optimization','daily_target'=>'3'],
];
$mediaSummary = ['targeted'=>'Total Targeted Outputs','completed'=>'Total Completed Outputs','pending'=>'Total Pending Outputs','long_short'=>'How Much Total Long Video & Short Video','seo_check'=>'Video SEO And Quality Check','best_video'=>'Best Video','content'=>'Major Content / News Covered','achievement'=>'Major Achievement','issue'=>'Major Issue / Delay','reason_pending'=>'Reason for Pending Work','support'=>'Support Required','priority'=>'Priority for Next Working Day'];
$add(['monikamishra', 'monika'], [
    'title'=>'DAILY WORK REPORT – MEDIA SUPERVISOR','designation'=>'Media Supervisor','tables'=>[
        $ido,
        ['key'=>'daily_targets','title'=>'DAILY TARGET VS. ACHIEVEMENT','columns'=>['work_type'=>'Work / Content Type','timeline'=>'Time Line','daily_target'=>'Daily Target','completed'=>'Completed','pending'=>'Pending','quality_remarks'=>'Quality / Remarks'],'rows'=>$mediaRows],
    ], 'summaries'=>[array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$mediaSummary]), array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>array_merge($videoManagement,['pending_videos'=>'Pending Videos'])])],
]);

$communicationRows = array_fill(0, 9, []);
$communicationSummary = ['calls_completed'=>'Total Calls / Communications Completed','approvals'=>'Approvals / Confirmations Received','data_collected'=>'Data / Information Collected','coordination'=>'Major Communication / Coordination Completed','followups'=>'Pending Follow-ups','issues'=>'Issues / Delays','support'=>'Support Required','priority'=>"Tomorrow's Priority"];
$add(['prashantmeshram', 'prashant'], [
    'title'=>'DAILY WORK REPORT – COMMUNICATION COORDINATOR','designation'=>'Communication Coordinator','tables'=>[
        $ido,
        ['key'=>'communication_tasks','title'=>'DAILY CALL / COMMUNICATION TASKS','columns'=>['task'=>'Call / Task','person'=>'Person / Team','purpose'=>'Purpose','target'=>'Required / Target','timeline'=>'Time Line','completed'=>'Completed','outcome'=>'Remarks / Outcome'],'rows'=>$communicationRows],
        ['key'=>'communication_log','title'=>'CALL / COMMUNICATION LOG','columns'=>['date_time'=>'Date / Time','person'=>'Person Contacted','purpose'=>'Call / Communication Purpose','discussion'=>'Discussion / Information','action'=>'Action Required','status'=>'Status'],'rows'=>array_fill(0,10,[])],
        ['key'=>'followup_tracker','title'=>'COORDINATION & FOLLOW-UP TRACKER','columns'=>['task'=>'Task / Requirement','owner'=>'Responsible Person','followup'=>'Follow-up Required','deadline'=>'Deadline','status'=>'Status','remarks'=>'Remarks'],'rows'=>array_fill(0,8,[])],
    ],'summaries'=>[array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$communicationSummary]),$management],
]);

$add(['shashikant', 'shashikantrajpoot'], [
    'title'=>'DAILY WORK REPORT – VIDEO EDITOR','designation'=>'Video Editor','tables'=>[
        $ido,
        ['key'=>'daily_targets','title'=>'DAILY TARGET VS. ACHIEVEMENT','columns'=>$videoColumns,'rows'=>$videoRows],
    ],'summaries'=>[array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$videoSummary]),array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>$videoManagement])],
]);

$sumitProjects = array_map(static function($project,$target){return ['project'=>$project,'daily_target'=>$target];}, ['Jital','Adivasi Trove','Akalp','News Point MP','Adivasi Samachar','KrishiGK','Project / Page 07','Project / Page 08','Project / Page 09','Project / Page 10','Additional Project / Page'], ['1','2','1','4','2','Weekly 1','','','','','']);
$sumitTypes = array_map(static function($type){return ['video_type'=>$type];}, ['Long Videos / YouTube','Shorts','Reels','News / Update Videos','Interview / Podcast','Explainer / Informational','Promotional Videos','Social Media Videos','Event / Coverage Videos','Other']);
$sumitActivities = array_map(static function($activity){return ['activity'=>$activity];}, ['Raw footage received / organized','Footage selection and cutting','Long-form video editing','Shorts / Reels editing','Transitions, effects and motion graphics','Voice-over / audio editing','Music and sound effects','Subtitles / captions / text overlays','Thumbnail / cover frame coordination','Color correction / grading','Branding, logo and visual consistency check','Final quality check and revisions','Video export and format optimization','File handover / upload','Revision requests handled','Pending videos and blockers','Next-day editing plan']);
$sumitKpis = array_map(static function($kpi){return ['kpi'=>$kpi];}, ['Total Videos Completed','Long Videos Completed','Shorts Completed','Reels Completed','Other Videos Completed','Videos Under Editing','Videos Pending','Revisions Completed','Average Turnaround Time','Raw Footage Received','Videos Delivered / Handed Over']);
$add(['sumit'], [
    'title'=>'DAILY WORK REPORT – VIDEO EDITOR','designation'=>'Video Editor','tables'=>[
        $ido,
        ['key'=>'project_video_work','title'=>'PROJECT-WISE VIDEO WORK','columns'=>['project'=>'Project / Page','daily_target'=>'Daily Target','timeline'=>'Time Line','video_type'=>'Video Type','video_count'=>'No. of Videos','details'=>'Work Completed / Details','status_remarks'=>'Status / Remarks'],'rows'=>$sumitProjects],
        ['key'=>'video_output_tracker','title'=>'VIDEO TYPE / OUTPUT TRACKER','columns'=>['video_type'=>'Video Type','assigned'=>'Assigned','completed'=>'Completed','under_editing'=>'Under Editing','pending_reason'=>'Pending / Reason'],'rows'=>$sumitTypes],
        ['key'=>'editing_activity','title'=>'DAILY VIDEO EDITING ACTIVITY TRACKER','columns'=>['activity'=>'Activity','daily_update'=>'Daily Update / Details','status'=>'Status','remarks'=>'Remarks / Issues'],'rows'=>$sumitActivities],
        ['key'=>'video_kpis','title'=>'DAILY VIDEO PRODUCTION KPI SUMMARY','columns'=>['kpi'=>'KPI','today'=>'Today','previous_day'=>'Previous Day','change'=>'Change'],'rows'=>$sumitKpis],
    ],'summaries'=>[array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>$videoManagement])],
]);

$add(['shaguphtasalim'], [
    'title'=>'DAILY OPERATIONS REPORT','designation'=>'Operations Manager','company'=>'','name_label'=>'Name','manager_label'=>'Reports To','tables'=>[$ido],
    'summaries'=>[
        ['key'=>'operations_snapshot','title'=>'1. DAILY OPERATIONS SNAPSHOT','fields'=>[
            'targets'=>'Targets Planned vs. Achieved Today','tasks'=>'Tasks Completed / Total Planned','deadlines'=>'Deadlines Missed / At Risk',
            'major_operations'=>'Major Operational Work Completed','issues'=>'Issues / Escalations','support'=>'Support Required',
        ]],
        $management,
    ],
]);

$add(['poonam'], [
    'title' => 'DAILY WORK REPORT', 'designation' => 'Software Developer', 'subtitle' => 'Software Developer','employee_default'=>'Poonam',
    'manager_default' => 'Ravindra Jain',
    'meta_fields' => [
        ['Employee Name', 'employee_name', ''], ['Date', 'date', ''],
        ['Designation', 'designation', 'Software Developer'], ['Project / Client', 'project_client', ''],
        ['Reporting Manager', 'reporting_manager', 'Ravindra Jain'], ['Work Mode', 'work_mode', 'Office'],
    ],
    'tables' => [
        ['key'=>'developer_tasks','title'=>'2. Detailed Task Report','columns'=>[
            'sr_no'=>'Sr. No.','project'=>'Project / Module','task'=>'Task','actual'=>'Actual Work Done',
            'status'=>'Status','time_spent'=>'Time Spend','completion_date'=>'Project Completion Date','task_description'=>'Task Description','remarks'=>'Remarks',
        ],'rows'=>[['sr_no'=>'1']]],
        ['key'=>'blockers','title'=>'5. Blockers / Dependencies','columns'=>['blocker'=>'Blocker / Dependency','impact'=>'Impact','support'=>'Required Support','owner_eta'=>'Owner / ETA'],'rows'=>[[]]],
        ['key'=>'tomorrow_plan','title'=>'6. Plan for Tomorrow','columns'=>['priority'=>'Priority','task'=>'Task / Module','output'=>'Expected Output','estimated_time'=>'Estimated Time'],'rows'=>[[]]],
    ],
    'summaries' => [
        ['key'=>'work_summary','title'=>"1. Today's Work Summary",'fields'=>['summary'=>'Summary']],
        ['key'=>'remarks','title'=>'7. Remarks','fields'=>['remarks'=>'Remarks'],'defaults'=>['remarks'=>'Tonight I will complete the server migration']],
    ],
]);

$add(['vinaykumarpatel','vinay'], [
    'title'=>'DAILY WORK REPORT – E-COMMERCE MANAGER','designation'=>'E-Commerce Manager','employee_default'=>'Mr. Vinay Kumar Patel',
    'meta_fields'=>[['Employee Name','employee_name','Mr. Vinay Kumar Patel'],['Date','date',''],['Designation','designation','E-Commerce Manager'],['Reporting Manager','reporting_manager','']],
    'tables'=>[
        ['key'=>'ecommerce_daily_work','title'=>'DAILY WORK TRACKER','columns'=>[
            'work_area'=>'Work Area','daily_update'=>'Daily Update / Details','daily_target'=>'Daily Target','timeline'=>'Time Line','status'=>'Status','remarks'=>'Remarks / Issues',
        ],'rows'=>[
            ['work_area'=>'Marketplaces','daily_update'=>'Amazon / Flipkart / Meesho / Website / Other'],['work_area'=>'Orders','daily_update'=>'Total orders received / processed / pending'],
            ['work_area'=>'Sales','daily_update'=>'Total sales value / GMV'],['work_area'=>'Returns & Cancellations','daily_update'=>'Number of returns/cancellations and reasons'],
            ['work_area'=>'Product Listings','daily_update'=>'New products listed / existing listings updated'],['work_area'=>'Inventory','daily_update'=>'Stock checked / low-stock / out-of-stock SKUs'],
            ['work_area'=>'Pricing','daily_update'=>'Price updates / competitor price checks'],['work_area'=>'Promotions & Offers','daily_update'=>'Deals, discounts, coupons and offers managed'],
            ['work_area'=>'Marketplace Ads','daily_update'=>'Campaigns monitored / optimized'],['work_area'=>'Website','daily_update'=>'Product, order, payment or technical issues checked'],
            ['work_area'=>'Customer Queries','daily_update'=>'Queries / complaints handled'],['work_area'=>'Seller Account Health','daily_update'=>'Warnings, ratings, policy/account issues'],
            ['work_area'=>'Competitor Analysis','daily_update'=>'Competitor pricing, products and offers reviewed'],['work_area'=>'Analytics','daily_update'=>'Sales, traffic, conversion and campaign performance reviewed'],
            ['work_area'=>'Team Coordination','daily_update'=>'Tasks assigned / followed up with team'],['work_area'=>'Issues / Escalations','daily_update'=>'Operational or marketplace issues and action taken'],
            ['work_area'=>'Pending Tasks','daily_update'=>'Tasks carried forward with expected completion'],['work_area'=>'Plan for Tomorrow','daily_update'=>'Priority tasks for next working day'],
        ]],
        ['key'=>'ecommerce_kpis','title'=>'DAILY KPI SUMMARY','columns'=>['kpi'=>'KPI','today'=>'Today','previous_day'=>'Previous Day','change'=>'Change'],'rows'=>array_map(static function($kpi){return ['kpi'=>$kpi];},[
            'Total Orders','Total Sales','Average Order Value','Returns','Cancellations','Marketplace Orders','Website Orders','Ad Spend','Ad Sales','ROAS','Website Traffic','Conversion Rate','Low-Stock SKUs',
        ])],
    ],
    'summaries'=>[['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>[
        'achievement'=>'Major Achievement','issue'=>'Major Issue','action'=>'Action Taken','pending_other_team'=>'Pending from Other Team / Department','tomorrow_priority'=>"Tomorrow's Priority",
    ]]],
]);

$fanPageProfile = [
    'title'=>'FAN PAGE SHARING – DAILY WORK REPORT',
    'subtitle'=>'Individual Reporting Format | To be submitted separately by each team member',
    'company'=>'','designation'=>'Fan Page Sharing Team','meta_layout'=>'field_value',
    'meta_fields'=>[['Employee Name','employee_name',''],['Reporting Date','date',''],['Department / Team','department','Fan Page Sharing Team']],
    'tables'=>[
        ['key'=>'ido_tasks','title'=>'UPDATE FROM I-DO (Auto Fetch)','columns'=>['sr_no'=>'S. No.','project'=>'Project','task'=>'Task','actual'=>'Actual Work Done','status'=>'Status','task_description'=>'Task Description','remark'=>'Remark'],'rows'=>array_map(static function($i){return ['sr_no'=>(string)$i];},range(1,4))],
        ['key'=>'sharing_summary','title'=>'2. Daily Sharing & Posting Summary','columns'=>['activity'=>'Platform / Activity','target'=>'Target','completed'=>'Completed','pending'=>'Pending','remarks'=>'Remarks'],'rows'=>[
            ['activity'=>'Baaz Ki Nazar'],['activity'=>'US Fan Pages Sharing'],['activity'=>'WhatsApp Sharing'],['activity'=>'Other assigned pages / platforms'],['activity'=>'Total'],
        ]],
        ['key'=>'sharing_records','title'=>'3. Detailed Sharing Record','columns'=>['sr_no'=>'S. No.','page'=>'Page / Account / Group Name','platform'=>'Platform','posts_shared'=>'No. of Posts Shared','proof'=>'Post / Proof Link or Screenshot Reference'],'rows'=>array_map(static function($i){return ['sr_no'=>(string)$i];},range(1,5))],
        ['key'=>'sharing_issues','title'=>'4. Issues, Pending Work & Support Required','columns'=>['sr_no'=>'S. No.','issue'=>'Issue / Pending Task','reason'=>'Reason','action'=>'Action Taken / Support Required','closure'=>'Expected Closure'],'rows'=>array_map(static function($i){return ['sr_no'=>(string)$i];},range(1,3))],
    ],
    'summaries'=>[
        ['key'=>'end_of_day','title'=>'5. End-of-Day Confirmation','fields'=>[
            'tasks_complete'=>'Were all assigned tasks completed?','pending_reason'=>'If no, mention pending tasks and reason.',
            'proof_recorded'=>'Have sharing links / screenshots been attached or recorded?','supervisor_support'=>'Any support or clarification required from the supervisor?',
        ]],
        ['key'=>'operations_review','title'=>"Operation's Review",'fields'=>['review'=>'Review']],
    ],
];
$add(['kritika','kritikasingh'], array_replace_recursive($fanPageProfile, ['employee_default'=>'Kritika']));
$add(['durga'], array_replace_recursive($fanPageProfile, ['employee_default'=>'Durga']));
$add(['pooja','poojafanpage'], array_replace_recursive($fanPageProfile, ['employee_default'=>'Pooja']));

$sonamProjects = [
    ['key'=>'jital_project','title'=>'Jital PROJECT','rows'=>[
        ['project'=>'Reel Thumb','daily_target'=>'1'],['project'=>'Event Graphic','daily_target'=>'2'],['project'=>'YouTube Thumb','daily_target'=>'1'],['project'=>'Paid campaigns','daily_target'=>'2'],['project'=>'Covers, Banner, & Print Material'],
        ['project'=>'Project / Page 06'],['project'=>'Project / Page 07'],['project'=>'Project / Page 08'],['project'=>'Project / Page 09'],['project'=>'Project / Page 10'],['project'=>'Additional Project / Page'],
    ]],
    ['key'=>'adivasi_trove_project','title'=>'Adivasi Trove PROJECT','rows'=>[
        ['project'=>'Event','daily_target'=>'2'],['project'=>'Reel Thumb','daily_target'=>'1'],['project'=>'E-commerce Material','daily_target'=>'2'],['project'=>'Pinterest Poster','daily_target'=>'1'],['project'=>'Paid campaigns'],['project'=>'Covers, Banner, & Print Material'],
        ['project'=>'Project / Page 06'],['project'=>'Project / Page 07'],['project'=>'Project / Page 08'],['project'=>'Project / Page 09'],['project'=>'Project / Page 10'],['project'=>'Additional Project / Page'],
    ]],
    ['key'=>'sb_mds_project','title'=>'SB / MDS PROJECT','rows'=>[['project'=>'Graphic','daily_target'=>'1'],[],[]]],
    ['key'=>'akalp_project','title'=>'Akalp PROJECT','rows'=>[['project'=>'Graphic','daily_target'=>'1'],[],[]]],
    ['key'=>'krishigk_project','title'=>'KrishiGK PROJECT','rows'=>[['project'=>'Graphic','daily_target'=>'1'],[],[]]],
];
$sonamProjectTables = [];
foreach ($sonamProjects as $projectSection) {
    $sonamProjectTables[] = [
        'key'=>$projectSection['key'], 'title'=>$projectSection['title'],
        'columns'=>['project'=>'Project / Page','daily_target'=>'Daily Target','timeline'=>'Time Line','design_type'=>'Design Type','design_count'=>'No. of Designs','details'=>'Work Completed / Details','status_remarks'=>'Status / Remarks'],
        'rows'=>$projectSection['rows'],
    ];
}
$add(['sonam','sonamsharma'], [
    'title'=>'DAILY WORK REPORT – GRAPHIC DESIGNER','designation'=>'Graphic Designer','employee_default'=>'Sonam',
    'tables'=>array_merge([$ido],$sonamProjectTables,[
        ['key'=>'design_output_tracker','title'=>'DESIGN TYPE / OUTPUT TRACKER','columns'=>['design_type'=>'Design Type','assigned'=>'Assigned','completed'=>'Completed','under_design'=>'Under Design','pending_reason'=>'Pending / Reason'],'rows'=>array_map(static function($type){return ['design_type'=>$type];},[
            'Social Media Posts','Instagram / Facebook Creatives','Story Designs','YouTube Thumbnails','Reel / Short Covers','Website Banners','E-commerce Banners / Creatives','Advertisement Creatives','Event / Campaign Designs','Office / Print Designs','Infographics','Presentation / Corporate Designs','Other',
        ])],
        ['key'=>'design_activity','title'=>'DAILY DESIGN ACTIVITY TRACKER','columns'=>['activity'=>'Activity','daily_update'=>'Daily Update / Details','status'=>'Status','remarks'=>'Remarks / Issues'],'rows'=>array_map(static function($activity){return ['activity'=>$activity];},[
            'Design brief received and understood','Creative concept / reference research','Social media creative designing','Banner / advertisement designing','Thumbnail designing','Website / e-commerce creative designing','Print / office material designing','Infographic / presentation designing','Image editing / retouching','Typography, layout and visual hierarchy','Branding, logo and brand guideline check','Color correction / image enhancement','Final quality check','Design export in required formats / sizes','Client / manager feedback incorporated','Revision requests completed','Pending designs / blockers','Next-day design plan',
        ])],
        ['key'=>'design_kpis','title'=>'DAILY DESIGN PRODUCTION KPI SUMMARY','columns'=>['kpi'=>'KPI','today'=>'Today','previous_day'=>'Previous Day','change'=>'Change'],'rows'=>array_map(static function($kpi){return ['kpi'=>$kpi];},[
            'Total Designs Completed','Social Media Creatives','Thumbnails Completed','Banners Completed','Advertisement Creatives','Print / Office Designs','Other Designs','Designs Under Progress','Designs Pending','Revisions Completed','Average Turnaround Time','Designs Delivered / Handed Over',
        ])],
    ]),
    'summaries'=>[['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>[
        'achievement'=>'Major Achievement','major_design'=>'Major Project / Design Completed','issue'=>'Major Issue / Challenge','revision_feedback'=>'Revision / Feedback Received','support'=>'Support Required','pending'=>'Pending Designs','tomorrow_priority'=>"Tomorrow's Priority",
    ]]],
]);

return $profiles;
