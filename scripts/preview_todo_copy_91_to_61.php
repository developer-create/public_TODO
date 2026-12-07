<?php

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$from = '2026-04-23 00:00:00';
$to = '2026-06-03 23:59:59';
$sourceUserId = 91;
$targetUserId = 61;

$ids = DB::table('activity_log')
    ->where('causer_id', $sourceUserId)
    ->where('description', 'edited')
    ->whereBetween('created_at', [$from, $to])
    ->where('subject_type', 'like', '%ToDo%')
    ->distinct()
    ->pluck('subject_id');

echo "Todos edited by {$sourceUserId} in range: " . $ids->count() . PHP_EOL;

$assignedTo91 = DB::table('essentials_todos_users')
    ->whereIn('todo_id', $ids)
    ->where('user_id', $sourceUserId)
    ->distinct()
    ->pluck('todo_id');

echo "Of those, assigned to {$sourceUserId}: " . $assignedTo91->count() . PHP_EOL;

// Also todos created in range by 91 or assigned only to 91
$createdBy91 = DB::table('essentials_to_dos')
    ->where('created_by', $sourceUserId)
    ->whereBetween('updated_at', [$from, $to])
    ->pluck('id');

$union = $ids->merge($assignedTo91)->merge($createdBy91)->unique()->values();
echo "Union candidate ids: " . $union->count() . PHP_EOL;

// Broader: assigned to 91, updated in range
$broad = DB::table('essentials_to_dos as etd')
    ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
    ->where('etu.user_id', $sourceUserId)
    ->whereBetween('etd.updated_at', [$from, $to])
    ->distinct()
    ->count('etd.id');
echo "Assigned to {$sourceUserId}, updated in range: {$broad}" . PHP_EOL;

$alSample = DB::table('activity_log')
    ->where('causer_id', $sourceUserId)
    ->whereBetween('created_at', [$from, $to])
    ->where('subject_type', 'like', '%ToDo%')
    ->select('description', DB::raw('count(*) as c'))
    ->groupBy('description')
    ->get();
echo "activity_log descriptions for 91:" . PHP_EOL;
foreach ($alSample as $row) {
    echo "  {$row->description}: {$row->c}" . PHP_EOL;
}

$any91 = DB::table('essentials_todos_users')->where('user_id', $sourceUserId)->count();
echo "Total todos assigned to {$sourceUserId}: {$any91}" . PHP_EOL;

$range = DB::table('essentials_to_dos as etd')
    ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
    ->where('etu.user_id', $sourceUserId)
    ->selectRaw('MIN(etd.updated_at) as min_u, MAX(etd.updated_at) as max_u, MIN(etd.created_at) as min_c, MAX(etd.created_at) as max_c')
    ->first();
echo "Date range for 91 todos: " . json_encode($range) . PHP_EOL;

$in2025 = DB::table('essentials_to_dos as etd')
    ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
    ->where('etu.user_id', $sourceUserId)
    ->whereBetween('etd.updated_at', ['2025-04-23 00:00:00', '2025-06-03 23:59:59'])
    ->count();
echo "2025-04-23 to 2025-06-03 updated count: {$in2025}" . PHP_EOL;

foreach (['2026-04-01', '2026-04-22', '2026-04-23', '2026-03-01'] as $start) {
    $c = DB::table('essentials_to_dos as etd')
        ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
        ->where('etu.user_id', $sourceUserId)
        ->where('etd.updated_at', '>=', $start)
        ->count();
    echo "Assigned 91, updated >= {$start}: {$c}" . PHP_EOL;
}

$user61 = DB::table('essentials_todos_users')->where('user_id', $targetUserId)->count();
echo "Total todos assigned to {$targetUserId}: {$user61}" . PHP_EOL;

$byDate = DB::table('essentials_to_dos as etd')
    ->join('essentials_todos_users as etu', 'etu.todo_id', '=', 'etd.id')
    ->where('etu.user_id', $sourceUserId)
    ->whereBetween('etd.date', ['2026-04-23', '2026-06-03 23:59:59'])
    ->count();
echo "Assigned 91, todo date in 2026-04-23..2026-06-03: {$byDate}" . PHP_EOL;

$both = DB::table('essentials_todos_users as u91')
    ->join('essentials_todos_users as u61', function ($j) use ($targetUserId) {
        $j->on('u91.todo_id', '=', 'u61.todo_id')->where('u61.user_id', $targetUserId);
    })
    ->where('u91.user_id', $sourceUserId)
    ->count();
echo "Todos assigned to BOTH {$sourceUserId} and {$targetUserId}: {$both}" . PHP_EOL;
