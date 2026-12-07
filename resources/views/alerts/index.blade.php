@extends('layouts.app')
@section('title', 'Alerts')

@section('content')
<style>
    /* =========================================================================
       ALERTS FEED — Clean Date-Grouped Feed with Yellow Unread Bar & Live Clock
       Matches Light Mode & Midnight Velvet / Coral Aurora Dark Mode
       ========================================================================= */
    .ak-alerts-wrap {
        padding: 16px 22px 42px;
        max-width: 1460px;
        margin: 0 auto;
    }
    .ak-alerts-top {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 14px;
    }
    .ak-alerts-title-row {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .ak-alerts-title {
        margin: 0;
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.02em;
    }
    .ak-alerts-sub {
        margin: 4px 0 0;
        font-size: 13px;
        color: #64748b;
    }
    .ak-alerts-clock {
        text-align: right;
    }
    .ak-alerts-clock-time {
        font-size: 19px;
        font-weight: 800;
        color: #0f172a;
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }
    .ak-alerts-clock-date {
        font-size: 12px;
        color: #64748b;
        margin-top: 2px;
    }

    /* Count Badges */
    .ak-badge-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 800;
        line-height: 1.3;
    }
    .ak-badge-yellow { background: #f59e0b; color: #111827; }
    .ak-badge-green { background: #10b981; color: #ffffff; }
    .ak-badge-blue { background: #3b82f6; color: #ffffff; }
    .ak-badge-read { background: rgba(148, 163, 184, 0.25); color: #64748b; }

    /* Toolbar: Tabs + Search + Mark All Read */
    .ak-alerts-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 10px;
    }
    .ak-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 7px 13px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .ak-tab-btn.is-active {
        background: #1e293b;
        border-color: #1e293b;
        color: #ffffff;
    }
    .ak-search-input {
        flex: 1 1 260px;
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 13px;
    }
    .ak-mark-all-btn {
        padding: 7px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #334155;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
    }
    .ak-mark-all-btn:hover {
        border-color: #f59e0b;
        color: #b45309;
    }

    /* Legend line */
    .ak-legend-row {
        display: flex;
        align-items: center;
        gap: 16px;
        font-size: 12px;
        color: #64748b;
        margin-bottom: 12px;
    }
    .ak-legend-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 5px;
    }

    /* 4 Dropdown Filter Bar */
    .ak-filter-grid {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 18px;
    }
    .ak-filter-select {
        flex: 1 1 180px;
        padding: 8px 12px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
    }
    .ak-filter-action {
        padding: 8px 14px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #0f172a;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        text-decoration: none !important;
    }

    /* Date Group Label & Card */
    .ak-date-heading {
        font-size: 12.5px;
        font-weight: 700;
        color: #64748b;
        margin: 16px 0 8px 2px;
    }
    .ak-group-card {
        border-radius: 14px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        box-shadow: 0 4px 16px rgba(15, 23, 42, 0.05);
        margin-bottom: 14px;
    }
    .ak-alert-row {
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 14px 18px 14px 16px;
        border-bottom: 1px solid #f1f5f9;
        border-left: 4px solid transparent;
        text-decoration: none !important;
        color: inherit;
        transition: background-color 0.15s ease;
    }
    .ak-alert-row:last-child {
        border-bottom: none;
    }
    .ak-alert-row:hover {
        background: rgba(245, 158, 11, 0.06);
    }
    .ak-alert-row.is-unread {
        border-left-color: #f59e0b;
    }
    .ak-alert-row.is-read {
        opacity: 0.70;
    }
    .ak-alert-time {
        width: 96px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        gap: 2px;
    }
    .ak-alert-time-main {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
    }
    .ak-alert-time-sub {
        font-size: 11px;
        color: #64748b;
    }
    .ak-alert-body {
        flex: 1;
        min-width: 0;
    }
    .ak-alert-meta-top {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 4px;
        font-size: 11.5px;
        font-weight: 600;
        color: #3b82f6;
    }
    .ak-alert-title {
        font-size: 14.5px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 3px;
        line-height: 1.3;
    }
    .ak-alert-desc {
        font-size: 12.5px;
        color: #475569;
        margin-bottom: 4px;
        line-height: 1.4;
    }
    .ak-alert-foot {
        font-size: 11.5px;
        color: #64748b;
    }
    .ak-alert-foot strong {
        color: #334155;
    }
    .ak-alert-chevron {
        color: #94a3b8;
        font-size: 13px;
        flex-shrink: 0;
    }

    /* Midnight Velvet & Coral Aurora Dark Mode */
    html.akalp-dark .ak-alerts-title,
    html.akalp-dark .ak-alerts-clock-time,
    html.akalp-dark .ak-alert-time-main,
    html.akalp-dark .ak-alert-title {
        color: #ffffff !important;
    }
    html.akalp-dark .ak-alerts-sub,
    html.akalp-dark .ak-alerts-clock-date,
    html.akalp-dark .ak-legend-row,
    html.akalp-dark .ak-date-heading,
    html.akalp-dark .ak-alert-time-sub,
    html.akalp-dark .ak-alert-desc,
    html.akalp-dark .ak-alert-foot {
        color: #a89ec9 !important;
    }
    html.akalp-dark .ak-alert-foot strong {
        color: #e2e8f0 !important;
    }
    html.akalp-dark .ak-tab-btn,
    html.akalp-dark .ak-search-input,
    html.akalp-dark .ak-mark-all-btn,
    html.akalp-dark .ak-filter-select,
    html.akalp-dark .ak-filter-action {
        background: rgba(20, 15, 34, 0.72) !important;
        border-color: rgba(255, 255, 255, 0.12) !important;
        color: #ede9fe !important;
    }
    html.akalp-dark .ak-tab-btn.is-active {
        background: linear-gradient(90deg, #ff4b6e 0%, #f5365c 100%) !important;
        border-color: transparent !important;
        color: #ffffff !important;
        box-shadow: 0 4px 16px rgba(245, 54, 92, 0.4);
    }
    html.akalp-dark .ak-group-card {
        background: rgba(20, 15, 34, 0.66) !important;
        border-color: rgba(255, 255, 255, 0.11) !important;
        backdrop-filter: blur(20px) saturate(145%);
        box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08), 0 14px 34px rgba(0, 0, 0, 0.44);
    }
    html.akalp-dark .ak-alert-row {
        border-bottom-color: rgba(255, 255, 255, 0.07) !important;
    }
    html.akalp-dark .ak-alert-row:hover {
        background: rgba(245, 54, 92, 0.08) !important;
    }
    html.akalp-dark .ak-alert-row.is-unread {
        border-left-color: #f59e0b !important;
    }
    html.akalp-dark .ak-badge-read {
        background: rgba(255, 255, 255, 0.10) !important;
        color: #cbd5e1 !important;
    }
</style>

<section class="content ak-alerts-wrap no-print">
    {{-- Top Header + Live Clock --}}
    <div class="ak-alerts-top">
        <div>
            <div class="ak-alerts-title-row">
                <h1 class="ak-alerts-title">Alerts</h1>
                <span class="ak-badge-pill ak-badge-yellow" id="ak_unread_top_badge">{{ $unreadCount }}</span>
            </div>
            <p class="ak-alerts-sub">Task updates and discussion follow-ups for you.</p>
        </div>
        <div class="ak-alerts-clock">
            <div class="ak-alerts-clock-time" id="ak_live_clock">{{ now()->format('g:i:s A') }}</div>
            <div class="ak-alerts-clock-date" id="ak_live_date">{{ now()->format('l, j F Y') }}</div>
        </div>
    </div>

    {{-- Tabs + Search + Mark All Read --}}
    <div class="ak-alerts-bar">
        <button type="button" class="ak-tab-btn is-active" data-tab="all">All</button>
        <button type="button" class="ak-tab-btn" data-tab="unread">
            Unread <span class="ak-badge-pill ak-badge-yellow" id="ak_unread_tab_badge">{{ $unreadCount }}</span>
        </button>
        <button type="button" class="ak-tab-btn" data-tab="new">
            New <span class="ak-badge-pill ak-badge-green">{{ $newCount }}</span>
        </button>
        <button type="button" class="ak-tab-btn" data-tab="updated">
            Updated <span class="ak-badge-pill ak-badge-blue">{{ $updatedCount }}</span>
        </button>

        <input type="text" id="ak_alert_search" class="ak-search-input" value="{{ $filterQ }}" placeholder="Search alerts">

        <form method="POST" action="{{ route('alerts.mark_all_read') }}" style="margin:0;">
            @csrf
            <button type="submit" class="ak-mark-all-btn">Mark all as read</button>
        </form>
    </div>

    {{-- Legend --}}
    <div class="ak-legend-row">
        <span><span class="ak-legend-dot" style="background:#f59e0b;"></span>Unread &mdash; yellow bar and badge</span>
        <span><span class="ak-legend-dot" style="background:#94a3b8;"></span>Read &mdash; faded text</span>
    </div>

    {{-- 4-Dropdown Filter Bar --}}
    <form method="GET" action="{{ route('alerts.index') }}" class="ak-filter-grid">
        <select name="department" class="ak-filter-select">
            <option value="">All Department</option>
            @foreach($departments as $did => $dname)
                <option value="{{ $did }}" {{ (string)$filterDept === (string)$did ? 'selected' : '' }}>{{ $dname }}</option>
            @endforeach
        </select>

        <select name="employee" class="ak-filter-select">
            <option value="">Employee</option>
            @foreach($employees as $eid => $ename)
                <option value="{{ $eid }}" {{ (string)$filterEmp === (string)$eid ? 'selected' : '' }}>{{ $ename }}</option>
            @endforeach
        </select>

        <select name="project" class="ak-filter-select">
            <option value="">Project</option>
            @foreach($projects as $pid => $pname)
                <option value="{{ $pid }}" {{ (string)$filterProj === (string)$pid ? 'selected' : '' }}>{{ $pname }}</option>
            @endforeach
        </select>

        <select name="task" class="ak-filter-select">
            <option value="">Task</option>
            @foreach($tasks as $tid => $tname)
                <option value="{{ $tid }}" {{ (string)$filterTask === (string)$tid ? 'selected' : '' }}>{{ mb_strimwidth($tname, 0, 55, '...') }}</option>
            @endforeach
        </select>

        <button type="submit" class="ak-filter-action">Filter</button>
        <a href="{{ route('alerts.index') }}" class="ak-filter-action">Clear</a>
    </form>

    {{-- Date-Grouped Alert Feed --}}
    <div id="ak_alerts_feed">
        @forelse($groupedAlerts as $groupLabel => $items)
            <div class="ak-date-group" data-group="{{ $groupLabel }}">
                <div class="ak-date-heading">{{ $groupLabel }}</div>
                <div class="ak-group-card">
                    @foreach($items as $item)
                        <a href="{{ route('alerts.open', $item['id']) }}"
                           class="ak-alert-row {{ $item['is_unread'] ? 'is-unread' : 'is-read' }}"
                           data-unread="{{ $item['is_unread'] ? '1' : '0' }}"
                           data-kind="{{ $item['event_kind'] }}"
                           data-search="{{ e($item['full_msg']) }}">
                            <div class="ak-alert-time">
                                <span class="ak-alert-time-main">{{ $item['time_str'] }}</span>
                                <span class="ak-alert-time-sub">{{ $item['date_str'] }}</span>
                                <span class="ak-alert-time-sub">{{ $item['ago_str'] }}</span>
                            </div>

                            <div class="ak-alert-body">
                                <div class="ak-alert-meta-top">
                                    <span style="display:inline-flex;align-items:center;gap:5px;color:{{ $item['dot_color'] }};">
                                        <span style="width:7px;height:7px;border-radius:50%;background:{{ $item['dot_color'] }};display:inline-block;"></span>
                                        {{ $item['event_label'] }}
                                    </span>
                                    @if($item['is_unread'])
                                        <span class="ak-badge-pill ak-badge-yellow">UNREAD 1</span>
                                    @else
                                        <span class="ak-badge-pill ak-badge-read">READ 1</span>
                                    @endif
                                </div>

                                <div class="ak-alert-title">{{ $item['title'] }}</div>
                                <div class="ak-alert-desc">{{ $item['description'] }}</div>

                                @if($item['dept_label'] || $item['emp_label'] || $item['proj_label'] || $item['task_label'])
                                    <div class="ak-alert-foot">
                                        @if($item['dept_label'])<strong>Dept:</strong> {{ $item['dept_label'] }} &nbsp;&middot;&nbsp; @endif
                                        @if($item['emp_label'])<strong>Employee:</strong> {{ $item['emp_label'] }} &nbsp;&middot;&nbsp; @endif
                                        @if($item['proj_label'])<strong>Project:</strong> {{ $item['proj_label'] }} &nbsp;&middot;&nbsp; @endif
                                        @if($item['task_label'])<strong>Task:</strong> {{ $item['task_label'] }}@endif
                                    </div>
                                @endif
                            </div>

                            <div class="ak-alert-chevron">
                                <i class="fas fa-chevron-right"></i>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="ak-group-card" style="padding:36px; text-align:center;">
                <i class="fas fa-bell-slash fa-2x text-muted" style="margin-bottom:10px;"></i>
                <p class="text-muted" style="margin:0;">No alerts match your current filters.</p>
            </div>
        @endforelse
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function() {
    // Live ticking clock
    function updateClock() {
        var now = new Date();
        var timeEl = document.getElementById('ak_live_clock');
        var dateEl = document.getElementById('ak_live_date');
        if (timeEl) {
            timeEl.textContent = now.toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit', second: '2-digit', hour12: true });
        }
        if (dateEl) {
            dateEl.textContent = now.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        }
    }
    updateClock();
    setInterval(updateClock, 1000);

    var activeTab = 'all';
    function filterClientRows() {
        var q = ($('#ak_alert_search').val() || '').trim().toLowerCase();
        $('.ak-date-group').each(function() {
            var $grp = $(this);
            var visibleInGroup = 0;
            $grp.find('.ak-alert-row').each(function() {
                var $row = $(this);
                var isUnread = $row.data('unread') == 1;
                var kind = String($row.data('kind') || '');
                var hay = String($row.data('search') || '').toLowerCase();
                var ok = true;
                if (activeTab === 'unread' && !isUnread) ok = false;
                if (activeTab === 'new' && kind !== 'new') ok = false;
                if (activeTab === 'updated' && kind !== 'updated') ok = false;
                if (q && hay.indexOf(q) === -1) ok = false;
                $row.toggle(ok);
                if (ok) visibleInGroup++;
            });
            $grp.toggle(visibleInGroup > 0);
        });
    }

    $('.ak-tab-btn').on('click', function() {
        $('.ak-tab-btn').removeClass('is-active');
        $(this).addClass('is-active');
        activeTab = $(this).data('tab') || 'all';
        filterClientRows();
    });

    $('#ak_alert_search').on('input', filterClientRows);
});
</script>
@endsection
