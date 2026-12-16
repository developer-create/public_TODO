<?php

/* Employee-specific daily report layouts based on the supplied Word templates. */
$ido = [
    'key' => 'ido_tasks',
    'title' => 'UPDATE FROM I-DO (Auto Fetch)',
    'columns' => ['task' => 'Task', 'project' => 'Project', 'status' => 'Status', 'remark' => 'Remark'],
    'rows' => array_fill(0, 4, []),
];
$summary = [
    'key' => 'work_summary',
    'title' => 'DAILY WORK SUMMARY',
    'fields' => [],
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
    ], 'summaries'=>[array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$mediaSummary]), array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>array_merge($videoManagement,['pending_videos'=>'Pending Videos'])]), $management],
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
    ],'summaries'=>[array_merge(['key'=>'work_summary','title'=>'DAILY WORK SUMMARY','fields'=>$videoSummary]),array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>$videoManagement]),$management],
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
    ],'summaries'=>[array_merge(['key'=>'management_summary','title'=>'DAILY MANAGEMENT SUMMARY','fields'=>$videoManagement]),$management],
]);

$add(['shaguphtasalim'], [
    'title'=>'DAILY OPERATIONS REPORT','designation'=>'Operations Manager','tables'=>[$ido],
    'summaries'=>[
        ['key'=>'operations_snapshot','title'=>'1. DAILY OPERATIONS SNAPSHOT','fields'=>[
            'targets'=>'Targets Planned vs. Achieved Today','tasks'=>'Tasks Completed / Total Planned','deadlines'=>'Deadlines Missed / At Risk',
            'major_operations'=>'Major Operational Work Completed','issues'=>'Issues / Escalations','support'=>'Support Required',
        ]],
        $management,
    ],
]);

return $profiles;
