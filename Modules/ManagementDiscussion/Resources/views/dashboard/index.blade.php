@extends('layouts.app')
@section('title', 'Management Discussion Board')

@section('css')
@include('management_discussion::partials.theme')
<style>
    .md-kpis { display:grid; grid-template-columns:repeat(5, minmax(0,1fr)); gap:10px; margin-bottom:12px; }
    a.md-kpi, a.md-kpi:hover { display:block; text-decoration:none; color:#fff !important; }
    .md-kpi { border-radius:12px; padding:12px 14px; color:#fff !important; min-height:86px; cursor:pointer; box-shadow:0 4px 12px rgba(15, 23, 42, 0.08); transition:transform 0.15s ease, box-shadow 0.15s ease; }
    .md-kpi:hover { transform:translateY(-2px); box-shadow:0 8px 18px rgba(15, 23, 42, 0.14); }
    a.md-bar-col, a.md-prog, a.md-legend-item { color:inherit; text-decoration:none; cursor:pointer; }
    a.md-bar-col:hover label, a.md-prog:hover { color:#f5365c; }
    .md-table tr.md-click { cursor:pointer; }
    .md-table tr.md-click:hover td { background:rgba(36, 91, 128, 0.06); }
    .md-kpi .lbl { font-size:11.5px; opacity:.92; margin-bottom:6px; font-weight:500; }
    .md-kpi .val { font-size:26px; font-weight:800; letter-spacing:-.03em; }
    .md-row3 { display:grid; grid-template-columns:1.1fr 1fr 1.1fr; gap:12px; margin-bottom:14px; }
    .md-row2 { display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:14px; }
    .md-age { display:flex; align-items:center; gap:12px; }
    .md-age-chart { width:150px; height:150px; position:relative; }
    .md-age-center { position:absolute; inset:0; display:flex; flex-direction:column; align-items:center; justify-content:center; pointer-events:none; color:#1e293b; }
    .md-legend { list-style:none; margin:0; padding:0; flex:1; font-size:12px; color:#334155; }
    .md-legend li { display:flex; justify-content:space-between; margin-bottom:6px; }
    .md-legend a.md-legend-item { display:flex; justify-content:space-between; width:100%; color:#334155; font-weight:500; }
    .md-legend i { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:6px; }
    .md-bars { display:flex; align-items:flex-end; gap:12px; height:160px; }
    .md-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end; }
    .md-bar { width:55%; border-radius:6px 6px 0 0; min-height:6px; position:relative; }
    .md-bar span { position:absolute; top:-18px; left:50%; transform:translateX(-50%); font-size:11px; font-weight:700; color:#1e293b; }
    .md-bar-col label { margin-top:6px; font-size:11px; color:#64748b; }
    .md-prog { margin-bottom:10px; display:block; color:#334155; }
    .md-prog .row-l { display:flex; justify-content:space-between; font-size:12px; margin-bottom:4px; color:#334155; font-weight:600; }
    .md-track { height:8px; background:#e2e8f0; border-radius:999px; overflow:hidden; }
    .md-track i { display:block; height:100%; border-radius:999px; background:linear-gradient(to right, #f5365c, #245b80) !important; }
    html.akalp-dark .md-age-center { color:#f8f7fc; }
    html.akalp-dark .md-age-center span { color:#a89ec9; font-size:11px; }
    html.akalp-dark .md-legend,
    html.akalp-dark .md-legend a.md-legend-item { color:#e9e4ff; }
    html.akalp-dark .md-legend a.md-legend-item:hover { color:#ff6b8a; }
    html.akalp-dark .md-bar span { color:#f8f7fc; }
    html.akalp-dark .md-bar-col label { color:#a89ec9 !important; }
    html.akalp-dark .md-prog,
    html.akalp-dark .md-prog .row-l { color:#e9e4ff; }
    html.akalp-dark .md-track { background:rgba(255, 255, 255, 0.1); }
    html.akalp-dark .md-track i { background:linear-gradient(90deg, #ff4b6e, #8b5cf6) !important; }
    html.akalp-dark .md-kpi { box-shadow:0 8px 22px rgba(4, 2, 12, 0.45); border:1px solid rgba(255, 255, 255, 0.14); }
    @media (max-width:1200px) {
        .md-kpis { grid-template-columns:repeat(3,minmax(0,1fr)); }
        .md-row3, .md-row2 { grid-template-columns:1fr; }
    }
</style>
@endsection

@section('content')
@php
    $statusColors = ['#6366f1','#3b82f6','#f59e0b','#f97316','#22c55e','#94a3b8'];
    $priColors = ['Critical'=>'#ef4444','High'=>'#f97316','Medium'=>'#eab308','Low'=>'#22c55e'];
    $statusTotal = array_sum($data['status_counts']);
    $priMax = max(1, max($data['priority_counts']));
@endphp
<div class="md-page" id="md-dash">
    <div class="md-top">
        <div>
            <h1>Management Discussion Board</h1>
            <p>From Discussion to Final Decision — complete tracking of projects and tasks</p>
        </div>
        <div class="md-filters">
            <input type="text" class="form-control" id="md_date_range" readonly>
            <a class="md-btn primary" href="{{ route('management_discussion.discussions.create') }}"><i class="fa fa-plus"></i> New Discussion</a>
            <a class="md-btn" href="{{ route('management_discussion.decisions.create') }}"><i class="fa fa-gavel"></i> New Decision</a>
        </div>
    </div>

    <div class="md-kpis" id="md-kpis">
        @foreach($data['kpis'] as $kpi)
            <a class="md-kpi" id="kpi-link-{{ $kpi['key'] }}" href="{{ $kpi['href'] }}" style="background:{{ $kpi['color'] }}">
                <div class="lbl"><i class="fa {{ $kpi['icon'] }}"></i> {{ $kpi['label'] }}</div>
                <div class="val" data-kpi="{{ $kpi['key'] }}">{{ $kpi['value'] }}</div>
            </a>
        @endforeach
    </div>

    <div class="md-row3">
        <div class="md-card">
            <h3>Task Status Overview</h3>
            <div class="md-age">
                <div class="md-age-chart">
                    <canvas id="statusChart"></canvas>
                    <div class="md-age-center"><b id="status-total">{{ $statusTotal }}</b><span>Open Tasks</span></div>
                </div>
                <ul class="md-legend" id="status-legend">
                    @foreach($data['status_counts'] as $label => $count)
                        @php $i = $loop->index; $pct = $statusTotal ? round($count / $statusTotal * 100) : 0; @endphp
                        <li><a class="md-legend-item" href="{{ $data['status_links'][$label] ?? '#' }}"><span><i style="background:{{ $statusColors[$i] ?? '#64748b' }}"></i>{{ $label }}</span><span>{{ $count }} ({{ $pct }}%)</span></a></li>
                    @endforeach
                </ul>
            </div>
        </div>
        <div class="md-card">
            <h3>Priority-wise Tasks</h3>
            <div class="md-bars" id="priority-bars">
                @foreach($data['priority_counts'] as $label => $count)
                    <a class="md-bar-col" href="{{ $data['priority_links'][$label] ?? '#' }}">
                        <div class="md-bar" style="height:{{ max(8, round($count / $priMax * 100)) }}%; background:{{ $priColors[$label] }}"><span>{{ $count }}</span></div>
                        <label>{{ $label }}</label>
                    </a>
                @endforeach
            </div>
        </div>
        <div class="md-card">
            <div class="md-card-h"><h3>Project Progress</h3><a id="link-progress" href="{{ $data['links']['progress'] }}">View All</a></div>
            <div id="progress-rows">
                @forelse($data['progress'] as $row)
                    <a class="md-prog" href="{{ $row['href'] }}">
                        <div class="row-l"><span>{{ $row['name'] }}</span><span>{{ $row['progress'] }}%</span></div>
                        <div class="md-track"><i style="width:{{ $row['progress'] }}%; background:#3b82f6"></i></div>
                    </a>
                @empty
                    <div class="md-empty">No projects found.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="md-row2">
        @include('management_discussion::dashboard.table', ['title' => 'Tasks Due Today', 'link' => $data['links']['due'], 'link_id' => 'link-due', 'cols' => ['code'=>'Task ID','project'=>'Project','name'=>'Task Description','owner'=>'Owner','due'=>'Due Date','priority'=>'Priority','status'=>'Status'], 'rows' => $data['due_today'], 'id' => 'due-body'])
        @include('management_discussion::dashboard.table', ['title' => 'Overdue Tasks', 'link' => $data['links']['overdue'], 'link_id' => 'link-overdue', 'cols' => ['code'=>'Task ID','project'=>'Project','owner'=>'Responsible','due'=>'Due Date','overdue_days'=>'Overdue Days','priority'=>'Priority'], 'rows' => $data['overdue_rows'], 'id' => 'overdue-body'])
    </div>
    <div class="md-row2">
        @include('management_discussion::dashboard.table', ['title' => 'Pending Management Decisions', 'link' => $data['links']['pending'], 'link_id' => 'link-pending', 'cols' => ['ref'=>'Decision No.','date'=>'Date','project'=>'Project','subject'=>'Subject','recommendation'=>'Recommendation','status'=>'Status'], 'rows' => $data['pending_decisions'], 'id' => 'pending-body'])
        @include('management_discussion::dashboard.table', ['title' => 'Recent Management Discussions', 'link' => $data['links']['discussions'], 'link_id' => 'link-disc', 'cols' => ['ref'=>'Discussion ID','date'=>'Date','project'=>'Project','subject'=>'Subject','topic'=>'Topic','participants'=>'Participants','status'=>'Status'], 'rows' => $data['recent_discussions'], 'id' => 'disc-body'])
    </div>
    <div class="md-row2">
        @include('management_discussion::dashboard.table', ['title' => 'Action Tasks (Latest)', 'link' => $data['links']['priority'], 'link_id' => 'link-action', 'cols' => ['code'=>'Task ID','project'=>'Project','name'=>'Task Description','owner'=>'Assigned To','due'=>'Due Date','priority'=>'Priority','status'=>'Status'], 'rows' => $data['action_tasks'], 'id' => 'action-body'])
        @include('management_discussion::dashboard.table', ['title' => 'Management Final Decision Register', 'link' => $data['links']['register'], 'link_id' => 'link-reg', 'cols' => ['ref'=>'Decision No.','date'=>'Date','project'=>'Project','subject'=>'Decision','approver'=>'Approved By','budget_fmt'=>'Budget','status'=>'Status'], 'rows' => $data['decision_register'], 'id' => 'reg-body'])
    </div>
</div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(function () {
    var payload = @json($data);
    var statusChart;
    var statusColors = ['#6366f1','#3b82f6','#f59e0b','#f97316','#22c55e','#94a3b8'];
    var priColors = {Critical:'#ef4444', High:'#f97316', Medium:'#eab308', Low:'#22c55e'};

    var statusLinks = payload.status_links || {};
    var priorityLinks = payload.priority_links || {};
    var tables = {
        'due-body': ['code','project','name','owner','due','priority','status'],
        'overdue-body': ['code','project','owner','due','overdue_days','priority'],
        'pending-body': ['ref','date','project','subject','recommendation','status'],
        'disc-body': ['ref','date','project','subject','topic','participants','status'],
        'action-body': ['code','project','name','owner','due','priority','status'],
        'reg-body': ['ref','date','project','subject','approver','budget_fmt','status']
    };
    var tableData = {
        'due-body': 'due_today',
        'overdue-body': 'overdue_rows',
        'pending-body': 'pending_decisions',
        'disc-body': 'recent_discussions',
        'action-body': 'action_tasks',
        'reg-body': 'decision_register'
    };
    var linkIds = {
        'link-due': 'due',
        'link-overdue': 'overdue',
        'link-pending': 'pending',
        'link-disc': 'discussions',
        'link-action': 'priority',
        'link-reg': 'register',
        'link-progress': 'progress'
    };

    function esc(v) { return $('<div>').text(v == null || v === '' ? '—' : v).html(); }
    function badge(v) { return '<span class="md-badge ' + esc(v) + '">' + esc(v) + '</span>'; }

    function doughnut(counts, links) {
        statusLinks = links || statusLinks;
        var labels = Object.keys(counts);
        var values = Object.values(counts);
        var el = document.getElementById('statusChart');
        if (!el) return;
        if (statusChart) statusChart.destroy();
        var total = values.reduce(function (a,b) { return a + Number(b); }, 0);
        var hasData = values.some(function (v) { return Number(v) > 0; });
        var isDark = document.documentElement.classList.contains('akalp-dark');
        statusChart = new Chart(el.getContext('2d'), {
            type: 'doughnut',
            data: { labels: labels, datasets: [{ data: hasData ? values : [1], backgroundColor: hasData ? statusColors : [isDark ? 'rgba(255,255,255,0.12)' : '#e2e8f0'], borderWidth: 0, cutout: '68%' }] },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { enabled: hasData } },
                onClick: function (evt, els) {
                    if (!els.length || !hasData) return;
                    var href = statusLinks[labels[els[0].index]];
                    if (href) window.location = href;
                }
            }
        });
        $('#status-total').text(total);
        $('#status-legend').html(labels.map(function (l, i) {
            var pct = total ? Math.round(counts[l] / total * 100) : 0;
            var href = statusLinks[l] || '#';
            return '<li><a class="md-legend-item" href="' + href + '"><span><i style="background:' + statusColors[i] + '"></i>' + esc(l) + '</span><span>' + counts[l] + ' (' + pct + '%)</span></a></li>';
        }).join(''));
    }

    function renderBars(counts, links) {
        priorityLinks = links || priorityLinks;
        var max = 1;
        Object.keys(counts).forEach(function (k) { max = Math.max(max, Number(counts[k]) || 0); });
        $('#priority-bars').html(Object.keys(counts).map(function (label) {
            var count = Number(counts[label]) || 0;
            var h = Math.max(8, Math.round(count / max * 100));
            return '<a class="md-bar-col" href="' + (priorityLinks[label] || '#') + '"><div class="md-bar" style="height:' + h + '%; background:' + (priColors[label] || '#64748b') + '"><span>' + count + '</span></div><label>' + esc(label) + '</label></a>';
        }).join(''));
    }

    function renderProgress(rows) {
        if (!rows || !rows.length) {
            $('#progress-rows').html('<div class="md-empty">No projects found.</div>');
            return;
        }
        $('#progress-rows').html(rows.map(function (row) {
            return '<a class="md-prog" href="' + (row.href || '#') + '"><div class="row-l"><span>' + esc(row.name) + '</span><span>' + row.progress + '%</span></div><div class="md-track"><i style="width:' + row.progress + '%; background:#3b82f6"></i></div></a>';
        }).join(''));
    }

    function renderTable(id, rows) {
        var cols = tables[id];
        var body = $('#' + id);
        if (!body.length) return;
        if (!rows || !rows.length) {
            body.html('<tr><td colspan="' + cols.length + '" class="md-empty">No records.</td></tr>');
            return;
        }
        body.html(rows.map(function (row) {
            var href = row.href || '';
            var tds = cols.map(function (key) {
                if (key === 'status' || key === 'priority') return '<td>' + badge(row[key]) + '</td>';
                return '<td>' + esc(row[key]) + '</td>';
            }).join('');
            return '<tr class="' + (href ? 'md-click' : '') + '" ' + (href ? 'data-href="' + href + '"' : '') + '>' + tds + '</tr>';
        }).join(''));
    }

    function apply(d) {
        (d.kpis || []).forEach(function (k) {
            $('[data-kpi="' + k.key + '"]').text(k.value);
            if (k.href) $('#kpi-link-' + k.key).attr('href', k.href);
        });
        doughnut(d.status_counts || {}, d.status_links || {});
        renderBars(d.priority_counts || {}, d.priority_links || {});
        renderProgress(d.progress || []);
        Object.keys(tableData).forEach(function (id) { renderTable(id, d[tableData[id]] || []); });
        Object.keys(linkIds).forEach(function (id) {
            if (d.links && d.links[linkIds[id]]) $('#' + id).attr('href', d.links[linkIds[id]]);
        });
    }

    doughnut(payload.status_counts, payload.status_links);
    $('#md-dash').on('click', 'tr.md-click', function () {
        var href = $(this).attr('data-href');
        if (href) window.location = href;
    });

    var statsUrl = window.location.pathname.replace(/\/dashboard\/?$/, '/dashboard-stats');
    var settings = $.extend(true, {}, dateRangeSettings);
    settings.startDate = moment(payload.start);
    settings.endDate = moment(payload.end);
    $('#md_date_range').daterangepicker(settings, function (start, end) {
        $('#md_date_range').val(start.format(moment_date_format) + ' ~ ' + end.format(moment_date_format));
        $.getJSON(statsUrl, {
            start_date: start.format('YYYY-MM-DD'),
            end_date: end.format('YYYY-MM-DD')
        }, apply);
    });
    $('#md_date_range').val(settings.startDate.format(moment_date_format) + ' ~ ' + settings.endDate.format(moment_date_format));
})();
</script>
@endsection
