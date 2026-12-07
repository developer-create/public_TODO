@extends('layouts.app')
@section('title', 'HR & Admin Dashboard')

@section('css')
<style>
    /* Scope styles to avoid breaking AdminLTE global elements */
    .hr-dashboard-wrapper {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
        background: #f1f5f9;
        margin: 15px 0 25px 0;
        padding: 0;
        color: #1e293b;
    }

    /* Container & Gutters (Spacious, balanced layout with equal card heights) */
    .hr-content-body {
        padding: 0;
    }
    .hr-content-body .row {
        display: flex;
        flex-wrap: wrap;
        margin-left: -8px;
        margin-right: -8px;
        margin-bottom: 16px;
    }
    .hr-content-body .row::before,
    .hr-content-body .row::after {
        display: none !important;
    }
    .hr-content-body .row > [class*="col-"] {
        display: flex;
        flex-direction: column;
        padding-left: 8px;
        padding-right: 8px;
        margin-bottom: 0;
    }

    /* Top Stats Grid (3 Rows layout: 4 cards Row 1, 3 cards Row 2, 2 cards Row 3) */
    .hr-stats-row {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    .hr-stat-col-row1 {
        grid-column: span 3;
    }
    .hr-stat-col-row2 {
        grid-column: span 4;
    }
    .hr-stat-col-row3 {
        grid-column: span 6;
    }
    @media (max-width: 992px) {
        .hr-stat-col-row1 {
            grid-column: span 6;
        }
        .hr-stat-col-row2 {
            grid-column: span 6;
        }
        .hr-stat-col-row3 {
            grid-column: span 12;
        }
    }
    @media (max-width: 576px) {
        .hr-stat-col-row1 {
            grid-column: span 12;
        }
        .hr-stat-col-row2 {
            grid-column: span 12;
        }
        .hr-stat-col-row3 {
            grid-column: span 12;
        }
    }
    .hr-stat-card {
        border-radius: 10px;
        padding: 20px 20px;
        min-height: 115px;
        color: #ffffff;
        display: flex;
        align-items: center;
        gap: 16px;
        position: relative;
        overflow: hidden;
        box-shadow: 0 4px 10px rgba(0, 0, 0, 0.08);
        transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.2s cubic-bezier(0.4, 0, 0.2, 1), filter 0.2s;
        cursor: pointer;
        user-select: none;
        text-decoration: none !important;
    }
    .hr-stat-card::after {
        content: '';
        position: absolute;
        right: -15px;
        bottom: -20px;
        width: 90px;
        height: 90px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(255,255,255,0.18) 0%, rgba(255,255,255,0) 70%);
        pointer-events: none;
    }
    .hr-stat-card:hover {
        transform: translateY(-3px) scale(1.01);
        box-shadow: 0 10px 22px rgba(0, 0, 0, 0.16);
        filter: brightness(1.03);
    }
    .hr-stat-card:active {
        transform: translateY(-1px) scale(0.99);
    }
    .hr-stat-link-icon {
        position: absolute;
        top: 10px;
        right: 12px;
        font-size: 11px;
        color: rgba(255, 255, 255, 0.5);
        transition: all 0.2s ease;
    }
    .hr-stat-card:hover .hr-stat-link-icon {
        color: rgba(255, 255, 255, 0.95);
        transform: translateX(2px);
    }
    .stat-bg-blue {
        background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    }
    .stat-bg-green {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }
    .stat-bg-orange {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }
    .stat-bg-red {
        background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
    }
    .stat-bg-purple {
        background: linear-gradient(135deg, #8b5cf6 0%, #6d28d9 100%);
    }
    .stat-bg-cyan {
        background: linear-gradient(135deg, #06b6d4 0%, #0891b2 100%);
    }
    .stat-bg-sky {
        background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    }
    .stat-bg-emerald {
        background: linear-gradient(135deg, #059669 0%, #047857 100%);
    }
    .stat-bg-indigo {
        background: linear-gradient(135deg, #6366f1 0%, #4338ca 100%);
    }
    .hr-stat-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.22);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        flex-shrink: 0;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    .hr-stat-info {
        flex: 1;
        min-width: 0;
    }
    .hr-stat-title {
        font-size: 13px;
        font-weight: 600;
        opacity: 0.95;
        margin-bottom: 6px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        text-transform: capitalize;
        letter-spacing: 0.2px;
    }
    .hr-stat-val-row {
        display: flex;
        align-items: baseline;
        gap: 10px;
        flex-wrap: wrap;
    }
    .hr-stat-number {
        font-size: 32px;
        font-weight: 800;
        line-height: 1;
    }
    .hr-stat-badge {
        font-size: 11px;
        font-weight: 700;
        background: rgba(255, 255, 255, 0.25);
        padding: 3px 8px;
        border-radius: 12px;
        line-height: 1.2;
        white-space: nowrap;
    }

    /* Common Card Styles - Compact & Zero Wasted Space */
    .hr-card {
        background: #ffffff;
        border-radius: 8px;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.05);
        border: 1px solid #e2e8f0;
        margin-bottom: 0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        width: 100%;
        height: 100%;
    }
    .hr-card-header {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }
    .hr-card-title {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        display: flex;
        align-items: center;
        gap: 7px;
        margin: 0;
    }
    .hr-card-title i {
        font-size: 14px;
    }
    .hr-card-link {
        font-size: 11px;
        font-weight: 600;
        color: #2563eb;
        text-decoration: none;
        transition: color 0.2s;
    }
    .hr-card-link:hover {
        color: #1d4ed8;
        text-decoration: underline;
    }
    .hr-card-body {
        padding: 8px 12px;
        flex: 1 1 auto;
        display: flex;
        flex-direction: column;
    }

    /* Attendance Donut & Legend */
    .hr-donut-container {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px;
        margin: auto 0;
    }
    .hr-donut-chart-wrap {
        position: relative;
        width: 140px;
        height: 140px;
        flex-shrink: 0;
    }
    .hr-donut-center-text {
        position: absolute;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        text-align: center;
        pointer-events: none;
    }
    .hr-donut-center-number {
        font-size: 18px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1;
    }
    .hr-donut-center-label {
        font-size: 9px;
        color: #64748b;
        font-weight: 600;
        margin-top: 2px;
        text-transform: uppercase;
    }
    .hr-legend-list {
        list-style: none;
        padding: 0;
        margin: 0;
        flex: 1;
    }
    .hr-legend-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        padding: 4px 0;
        border-bottom: 1px dashed #f1f5f9;
    }
    .hr-legend-item:last-child {
        border-bottom: none;
    }
    .hr-legend-label {
        display: flex;
        align-items: center;
        gap: 7px;
        color: #475569;
        font-weight: 500;
    }
    .hr-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
    }
    .hr-legend-val {
        font-weight: 700;
        color: #0f172a;
    }

    /* Horizontal Bar for Leaves */
    .hr-bar-row {
        display: flex;
        align-items: center;
        margin-bottom: 12px;
        gap: 10px;
    }
    .hr-bar-label {
        width: 90px;
        font-size: 12px;
        font-weight: 600;
        color: #334155;
        flex-shrink: 0;
    }
    .hr-bar-track {
        flex: 1;
        height: 18px;
        background: #f1f5f9;
        border-radius: 6px;
        overflow: hidden;
        position: relative;
    }
    .hr-bar-fill {
        height: 100%;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        padding-right: 8px;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
        transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .hr-bar-count {
        width: 24px;
        text-align: right;
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
    }

    /* Birthdays List */
    .hr-birthday-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .hr-birthday-item:last-child {
        border-bottom: none;
    }
    .hr-user-avatar-small {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #e2e8f0;
        color: #1e293b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 13px;
        flex-shrink: 0;
    }
    .hr-user-info-text {
        margin-left: 10px;
        flex: 1;
    }
    .hr-user-info-text .name {
        font-size: 13px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.2;
    }
    .hr-user-info-text .role {
        font-size: 11px;
        color: #64748b;
        margin-top: 1px;
    }
    .hr-gift-icon {
        color: #ef4444;
        font-size: 18px;
    }

    /* Mini Calendar - Full Width & Bottom Holidays List */
    .hr-calendar-container {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .hr-mini-cal {
        width: 100%;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 6px 8px;
        background: #ffffff;
    }
    .hr-mini-cal-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 4px;
        padding: 0 4px;
    }
    .hr-mini-cal-table {
        width: 100%;
        text-align: center;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .hr-mini-cal-table th {
        font-size: 10px;
        color: #94a3b8;
        font-weight: 700;
        padding: 3px 0;
    }
    .hr-mini-cal-table td {
        font-size: 11px;
        padding: 4px 0;
        color: #334155;
        font-weight: 500;
    }
    .cal-holiday {
        background: #ef4444;
        color: #ffffff !important;
        font-weight: 800;
        border-radius: 50%;
        display: inline-block;
        width: 20px;
        height: 20px;
        line-height: 20px;
    }
    .cal-today {
        background: #2563eb;
        color: #ffffff !important;
        font-weight: 800;
        border-radius: 50%;
        display: inline-block;
        width: 20px;
        height: 20px;
        line-height: 20px;
    }
    .hr-holiday-list {
        width: 100%;
        list-style: none;
        padding: 6px 0 0 0;
        margin: 0;
        border-top: 1px dashed #e2e8f0;
    }
    .hr-holiday-item {
        margin-bottom: 5px;
        font-size: 11px;
        line-height: 1.3;
        display: flex;
        gap: 6px;
        align-items: flex-start;
    }
    .hr-holiday-item .bullet {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #ef4444;
        margin-top: 4px;
        flex-shrink: 0;
    }
    .hr-holiday-date {
        font-weight: 700;
        color: #0f172a;
    }
    .hr-holiday-type {
        font-size: 9px;
        color: #64748b;
        display: block;
    }

    /* Funnel Chart */
    .hr-funnel-wrapper {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        padding: 6px 0;
        margin: auto 0;
    }
    .hr-funnel-level {
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: 30px;
        border-radius: 6px;
        color: #ffffff;
        font-size: 12px;
        font-weight: 700;
        padding: 0 14px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    .hr-funnel-level:hover {
        transform: scale(1.02);
    }

    /* Modern Tables */
    .hr-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 12px;
    }
    .hr-table th {
        font-weight: 700;
        color: #64748b;
        padding: 8px 10px;
        border-bottom: 1px solid #e2e8f0;
        background: #f8fafc;
        text-transform: uppercase;
        font-size: 10px;
        letter-spacing: 0.5px;
    }
    .hr-table td {
        padding: 8px 10px;
        border-bottom: 1px solid #f1f5f9;
        color: #1e293b;
        vertical-align: middle;
    }
    .hr-table tr:hover td {
        background: #f8fafc;
    }
    .hr-table .user-cell {
        display: flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
    }
    .hr-table .avatar {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        background: #e0f2fe;
        color: #0284c7;
        font-size: 11px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .hr-badge-rating {
        background: #dcfce7;
        color: #15803d;
        padding: 3px 8px;
        border-radius: 6px;
        font-weight: 800;
        font-size: 11px;
        display: inline-block;
    }
    .hr-badge-status-pending {
        background: #fee2e2;
        color: #dc2626;
        padding: 3px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11px;
    }
    .hr-badge-status-closed {
        background: #dcfce7;
        color: #16a34a;
        padding: 3px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 11px;
    }

    /* Alerts List */
    .hr-alert-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 9px 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .hr-alert-item:last-child {
        border-bottom: none;
    }
    .hr-alert-left {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12px;
        font-weight: 600;
        color: #1e293b;
    }
    .hr-alert-icon {
        width: 28px;
        height: 28px;
        border-radius: 6px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
    }
    .hr-alert-badge {
        font-size: 10px;
        font-weight: 700;
        padding: 2px 8px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #64748b;
    }

    /* Quick Tabs / Back to classic view */
    .hr-subnav-bar {
        background: #ffffff;
        padding: 10px 18px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .hr-subnav-links {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .hr-subnav-btn {
        padding: 6px 14px;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        transition: all 0.2s;
    }
    .hr-subnav-btn:hover, .hr-subnav-btn.active {
        background: #2563eb;
        color: #ffffff;
        border-color: #2563eb;
    }
</style>
        <!-- Half Leave Today Modal -->
        <div class="modal fade" id="halfLeaveTodayModal" tabindex="-1" role="dialog" aria-labelledby="halfLeaveTodayModalLabel">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="halfLeaveTodayModalLabel">
                            <i class="fas fa-adjust"></i> Half-Day Leaves Today ({{ $half_leave_today ?? 0 }})
                        </h4>
                    </div>
                    <div class="modal-body">
                        @if(!empty($half_leave_today_list) && $half_leave_today_list->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Employee</th>
                                            <th>Leave Type</th>
                                            <th>Leave Days</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($half_leave_today_list as $idx => $hl)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>{{ optional($hl->user)->user_full_name ?? 'N/A' }}</td>
                                                <td>{{ optional($hl->leave_type)->leave_type ?? '-' }}</td>
                                                <td>{{ $hl->leave_days }}</td>
                                                <td>{{ $hl->reason ?: '-' }}</td>
                                                <td><span class="label label-success">{{ ucfirst($hl->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted text-center" style="margin: 20px 0;">No half-day leaves today.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
@endsection

@section('content')
<div class="hr-dashboard-wrapper">
    <!-- Top Navigation Bar -->
    <div class="hr-subnav-bar">
        <div class="hr-subnav-links">
            <a href="{{ action([\Modules\Essentials\Http\Controllers\DashboardController::class, 'hrAdminDashboard']) }}" class="hr-subnav-btn active">
                <i class="fas fa-tachometer-alt"></i> Analytics Dashboard
            </a>
            <a href="{{ action([\Modules\Essentials\Http\Controllers\DashboardController::class, 'hrmDashboard']) }}" class="hr-subnav-btn">
                <i class="fas fa-th-list"></i> Classic HRM View
            </a>
            <a href="{{ action([\Modules\Essentials\Http\Controllers\AttendanceController::class, 'index']) }}" class="hr-subnav-btn">
                <i class="fas fa-clock"></i> Attendance
            </a>
            <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']) }}" class="hr-subnav-btn">
                <i class="fas fa-sign-out-alt"></i> Leaves
            </a>
            <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsHolidayController::class, 'index']) }}" class="hr-subnav-btn">
                <i class="fas fa-umbrella-beach"></i> Holidays
            </a>
        </div>
        <div style="display: flex; align-items: center; gap: 8px;">
            <div style="position: relative; width: 220px;">
                <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #94a3b8; font-size: 12px;"></i>
                <input type="text" id="hrQuickSearch" placeholder="Search employee, dept..." onkeyup="filterHrDashboard(this.value)" style="width: 100%; padding: 5px 10px 5px 28px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 12px; outline: none; background: #ffffff;">
            </div>
            <button onclick="window.print()" class="btn btn-default btn-sm" style="border-radius: 6px;">
                <i class="fas fa-print"></i> Print
            </button>
            <button onclick="location.reload()" class="btn btn-primary btn-sm" style="border-radius: 6px;">
                <i class="fas fa-sync-alt"></i> Refresh Data
            </button>
        </div>
    </div>

    <!-- Main Dashboard Content -->
    <div class="hr-content-body">
        <!-- 9 KPI Summary Cards across 3 Rows (All Clickable with Direct Navigation) -->
        <div class="hr-stats-row">
            <!-- 1. Total Employees (Row 1) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-blue" 
                 onclick="window.location.href='{{ action([\App\Http\Controllers\ManageUserController::class, 'index']) }}?status=active'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view all Active Employees (excludes inactive)">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Total Employees</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $total_employees }}</span>
                        @if($employee_growth != 0)
                            <span class="hr-stat-badge">
                                {{ $employee_growth > 0 ? '+' : '' }}{{ $employee_growth }}% vs last month
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. Present Today (Row 1) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-green" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\AttendanceController::class, 'index']) }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Today's Attendance">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-user-check"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Present Today</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $present_today }}</span>
                        <span class="hr-stat-badge">{{ $present_pct }}% of total</span>
                    </div>
                </div>
            </div>

            <!-- 3. On Leave Today (Row 1) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-orange" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']) }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Leaves">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-umbrella-beach"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">On Leave Today</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $on_leave_today }}</span>
                        <span class="hr-stat-badge">{{ $on_leave_pct }}%</span>
                    </div>
                </div>
            </div>

            <!-- 3b. Half Leave Today -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-sky" 
                 data-toggle="modal" 
                 data-target="#halfLeaveTodayModal" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Half-Day Leaves Today">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-adjust"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Half Leave Today</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $half_leave_today ?? 0 }}</span>
                        <span class="hr-stat-badge">{{ $half_leave_pct ?? 0 }}%</span>
                    </div>
                </div>
            </div>

            <!-- 4. Absent Today (Row 1) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-red" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\AttendanceController::class, 'index']) }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Attendance & Absentees">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-user-times"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Absent Today</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $absent_today }}</span>
                        <span class="hr-stat-badge">{{ $absent_pct }}%</span>
                    </div>
                </div>
            </div>

            <!-- 5. New Joiners (Row 2) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-purple" 
                 onclick="window.location.href='{{ action([\App\Http\Controllers\ManageUserController::class, 'index']) }}?status=active'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Active Users">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">New Joiners (Month)</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $new_joiners_count }}</span>
                        <span class="hr-stat-badge">&uarr; {{ $joiners_growth }}%</span>
                    </div>
                </div>
            </div>

            <!-- 6. Open Positions (Row 2) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-cyan" 
                 onclick="window.location.href='{{ url('/admin/recruitment/job_openings') }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Job Openings">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-briefcase"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Open Positions</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $open_positions }}</span>
                        <span class="hr-stat-badge">Active</span>
                    </div>
                </div>
            </div>

            <!-- 7. Pending Approvals (Row 2) -->
            <div class="hr-stat-card hr-stat-col-row1 stat-bg-sky" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']) }}?status=pending&status_filter=pending'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Pending Approvals">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-clipboard-check"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">Pending Approvals</div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number">{{ $pending_approvals_count }}</span>
                        <span class="hr-stat-badge">To Action</span>
                    </div>
                </div>
            </div>

            <!-- 8. Payroll This Month (Row 3) -->
            <div class="hr-stat-card hr-stat-col-row3 stat-bg-emerald" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index']) }}?month_year={{ $this_month_filter }}&month_year_filter={{ $this_month_filter }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view This Month's Payroll ({{ $this_month_name }})">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-money-check-alt"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">
                        <span style="background: rgba(255,255,255,0.22); padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 11px; margin-right: 5px;">PAYROLL</span>
                        This Month ({{ $this_month_name }})
                    </div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number" style="font-size: 26px;">@format_currency($payroll_this_month)</span>
                        <span class="hr-stat-badge">
                            <i class="fas fa-users"></i> {{ $payroll_this_month_count }} Employees
                        </span>
                        @if($payroll_growth != 0)
                            <span class="hr-stat-badge">
                                {{ $payroll_growth > 0 ? '+' : '' }}{{ $payroll_growth }}% vs last mo
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 9. Payroll Last Month (Row 3) -->
            <div class="hr-stat-card hr-stat-col-row3 stat-bg-indigo" 
                 onclick="window.location.href='{{ action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'index']) }}?month_year={{ $last_month_filter }}&month_year_filter={{ $last_month_filter }}'" 
                 role="button" 
                 tabindex="0" 
                 title="Click to view Last Month's Payroll ({{ $last_month_name }})">
                <span class="hr-stat-link-icon"><i class="fas fa-external-link-alt"></i></span>
                <div class="hr-stat-icon">
                    <i class="fas fa-file-invoice-dollar"></i>
                </div>
                <div class="hr-stat-info">
                    <div class="hr-stat-title">
                        <span style="background: rgba(255,255,255,0.22); padding: 2px 7px; border-radius: 4px; font-weight: 700; font-size: 11px; margin-right: 5px;">PAYROLL</span>
                        Last Month ({{ $last_month_name }})
                    </div>
                    <div class="hr-stat-val-row">
                        <span class="hr-stat-number" style="font-size: 26px;">@format_currency($payroll_last_month)</span>
                        <span class="hr-stat-badge">
                            <i class="fas fa-users"></i> {{ $payroll_last_month_count }} Employees
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 1: Employee Attendance | Leave Application | Holiday Calendar -->
        <div class="row">
            <!-- 1. Employee Attendance (Today) -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="fas fa-user-clock text-primary"></i> Employee Attendance (Today)
                        </h4>
                    </div>
                    <div class="hr-card-body">
                        <div class="hr-donut-container">
                            <div class="hr-donut-chart-wrap">
                                <canvas id="attendanceDonutChart"></canvas>
                                <div class="hr-donut-center-text">
                                    <div class="hr-donut-center-number">{{ $total_employees }}</div>
                                    <div class="hr-donut-center-label">Employees</div>
                                </div>
                            </div>
                            <ul class="hr-legend-list">
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #10b981;"></span> Present
                                    </span>
                                    <span class="hr-legend-val">{{ $present_today }} ({{ $present_pct }}%)</span>
                                </li>
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #f59e0b;"></span> On Leave
                                    </span>
                                    <span class="hr-legend-val">{{ $on_leave_today }} ({{ $on_leave_pct }}%)</span>
                                </li>
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #ef4444;"></span> Absent
                                    </span>
                                    <span class="hr-legend-val">{{ $absent_today }} ({{ $absent_pct }}%)</span>
                                </li>
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #64748b;"></span> Work From Home
                                    </span>
                                    <span class="hr-legend-val">{{ $wfh_today }} ({{ $wfh_pct }}%)</span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Leave Application -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-info">
                            <i class="fas fa-calendar-minus text-info"></i> Leave Application
                        </h4>
                        <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body">
                        @php
                            $max_leave_val = 1;
                            foreach($leave_distribution as $ld) {
                                if($ld['count_today'] > $max_leave_val) $max_leave_val = $ld['count_today'];
                                if($ld['count_month'] > $max_leave_val) $max_leave_val = $ld['count_month'];
                            }
                        @endphp
                        @forelse($leave_distribution as $ld)
                            @php
                                $display_count = $ld['count_today'] > 0 ? $ld['count_today'] : $ld['count_month'];
                                $w_pct = min(100, max(15, round(($display_count / max(1, $max_leave_val)) * 100)));
                            @endphp
                            <div class="hr-bar-row">
                                <span class="hr-bar-label">{{ $ld['type'] }}</span>
                                <div class="hr-bar-track">
                                    <div class="hr-bar-fill" style="width: {{ $w_pct }}%; background: {{ $ld['color'] }};">
                                        {{ $display_count }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="hr-bar-row">
                                <span class="hr-bar-label">Casual Leave</span>
                                <div class="hr-bar-track"><div class="hr-bar-fill" style="width: 25%; background: #3b82f6;">0</div></div>
                            </div>
                            <div class="hr-bar-row">
                                <span class="hr-bar-label">Sick Leave</span>
                                <div class="hr-bar-track"><div class="hr-bar-fill" style="width: 25%; background: #f59e0b;">0</div></div>
                            </div>
                            <div class="hr-bar-row">
                                <span class="hr-bar-label">Paid Leave</span>
                                <div class="hr-bar-track"><div class="hr-bar-fill" style="width: 25%; background: #10b981;">0</div></div>
                            </div>
                            <div class="hr-bar-row">
                                <span class="hr-bar-label">Other Leave</span>
                                <div class="hr-bar-track"><div class="hr-bar-fill" style="width: 25%; background: #8b5cf6;">0</div></div>
                            </div>
                        @endforelse
                        <p class="text-muted text-center" style="font-size: 11px; margin: 8px 0 0;">
                            <i class="fas fa-info-circle"></i> Showing active / current month distribution
                        </p>
                    </div>
                </div>
            </div>

            <!-- 3. Holiday Calendar -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="far fa-calendar-alt text-primary"></i> Holiday Calendar ({{ $today->format('M Y') }})
                        </h4>
                        <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsHolidayController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body">
                        <div class="hr-calendar-container">
                            <div class="hr-mini-cal">
                                <div class="hr-mini-cal-header">
                                    <span>&lt;</span>
                                    <span>{{ $today->format('F Y') }}</span>
                                    <span>&gt;</span>
                                </div>
                                @php
                                    $firstDayOfMonth = \Carbon\Carbon::create($today->year, $today->month, 1);
                                    $daysInMonth = $today->daysInMonth;
                                    $startDayOfWeek = $firstDayOfMonth->dayOfWeek; // 0 (Sun) to 6 (Sat)
                                @endphp
                                <table class="hr-mini-cal-table">
                                    <thead>
                                        <tr>
                                            <th>S</th><th>M</th><th>T</th><th>W</th><th>T</th><th>F</th><th>S</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            @for($i = 0; $i < $startDayOfWeek; $i++)
                                                <td></td>
                                            @endfor
                                            @for($d = 1; $d <= $daysInMonth; $d++)
                                                @php
                                                    $is_holiday = in_array($d, $holiday_dates);
                                                    $is_current_day = ($d == $today->day);
                                                    $curr_day_of_week = ($startDayOfWeek + $d - 1) % 7;
                                                @endphp
                                                <td>
                                                    @if($is_holiday)
                                                        <span class="cal-holiday">{{ $d }}</span>
                                                    @elseif($is_current_day)
                                                        <span class="cal-today">{{ $d }}</span>
                                                    @else
                                                        {{ $d }}
                                                    @endif
                                                </td>
                                                @if($curr_day_of_week == 6 && $d < $daysInMonth)
                                                    </tr><tr>
                                                @endif
                                            @endfor
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <ul class="hr-holiday-list">
                                @forelse($holidays_this_month as $holiday)
                                    <li class="hr-holiday-item">
                                        <span class="bullet"></span>
                                        <div>
                                            <span class="hr-holiday-date">{{ \Carbon\Carbon::parse($holiday->start_date)->format('d M') }}</span>
                                            <span>{{ $holiday->name }}</span>
                                            <span class="hr-holiday-type">{{ $holiday->note ?: 'National Holiday' }}</span>
                                        </div>
                                    </li>
                                @empty
                                    <li class="hr-holiday-item">
                                        <span class="bullet" style="background: #3b82f6;"></span>
                                        <div>
                                            <span class="hr-holiday-date">--</span>
                                            <span>No holidays scheduled this month</span>
                                        </div>
                                    </li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 2: Today's Birthdays | Hiring Status (Funnel) | Department-wise Headcount -->
        <div class="row">
            <!-- 4. Today's Birthdays -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-success">
                            <i class="fas fa-gift text-success"></i> Today's Birthdays ({{ count($todays_birthdays) }})
                        </h4>
                        <a href="{{ action([\App\Http\Controllers\ManageUserController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body">
                        @if(count($todays_birthdays) > 0)
                            @foreach($todays_birthdays as $bday_user)
                                <div class="hr-birthday-item">
                                    <div class="hr-user-avatar-small">
                                        {{ strtoupper(substr($bday_user->first_name ?? 'U', 0, 1)) }}
                                    </div>
                                    <div class="hr-user-info-text">
                                        <div class="name">{{ $bday_user->user_full_name }}</div>
                                        <div class="role">{{ $bday_user->department->name ?? 'Employee' }}</div>
                                    </div>
                                    <i class="fas fa-gift hr-gift-icon" title="Birthday Today!"></i>
                                </div>
                            @endforeach
                        @elseif(count($upcoming_birthdays) > 0)
                            <div style="font-size: 11px; color: #64748b; margin-bottom: 8px; font-weight: 600;">
                                Upcoming this month:
                            </div>
                            @foreach($upcoming_birthdays->take(3) as $ubday)
                                <div class="hr-birthday-item">
                                    <div class="hr-user-avatar-small">
                                        {{ strtoupper(substr($ubday->first_name ?? 'U', 0, 1)) }}
                                    </div>
                                    <div class="hr-user-info-text">
                                        <div class="name">{{ $ubday->user_full_name }}</div>
                                        <div class="role">{{ \Carbon\Carbon::parse($ubday->dob)->format('d M') }} &bull; {{ $ubday->department->name ?? 'Team Member' }}</div>
                                    </div>
                                    <i class="fas fa-birthday-cake text-muted" title="Upcoming Birthday"></i>
                                </div>
                            @endforeach
                        @else
                            <div class="text-center text-muted" style="padding: 24px 0;">
                                <i class="fas fa-birthday-cake fa-2x" style="color: #cbd5e1; margin-bottom: 8px;"></i>
                                <p style="font-size: 12px; margin: 0;">No birthdays recorded for today</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 5. Hiring Status (Funnel) -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="fas fa-filter text-primary"></i> Hiring Status (Funnel)
                        </h4>
                    </div>
                    <div class="hr-card-body">
                        <div class="hr-funnel-wrapper">
                            @php
                                $widths = [
                                    'Applied' => '100%',
                                    'Screened' => '82%',
                                    'Interview' => '65%',
                                    'Offered' => '48%',
                                    'Joined' => '32%',
                                ];
                            @endphp
                            @foreach($funnel_stages as $s_name => $s_data)
                                <div class="hr-funnel-level" style="width: {{ $widths[$s_name] ?? '60%' }}; background: {{ $s_data['color'] }};">
                                    <span>{{ $s_name }}: {{ $s_data['count'] }}</span>
                                    <span>({{ $s_data['pct'] }}%)</span>
                                </div>
                            @endforeach
                        </div>
                        <div style="font-size: 11px; text-align: center; color: #64748b; margin-top: 4px;">
                            Total Tracked Candidates: <strong>{{ $funnel_stages['Applied']['count'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. Department-wise Headcount -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="fas fa-building text-primary"></i> Department-wise Headcount
                        </h4>
                        <div style="font-size: 11px; display: flex; gap: 10px; font-weight: 600;">
                            <span style="color: #3b82f6;"><i class="fas fa-square"></i> Male</span>
                            <span style="color: #ec4899;"><i class="fas fa-square"></i> Female</span>
                        </div>
                    </div>
                    <div class="hr-card-body">
                        <div style="flex: 1; min-height: 200px; position: relative;">
                            <canvas id="deptHeadcountChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 3: Recruiter Performance | Employee Performance (YTD) | Top Performers -->
        <div class="row">
            <!-- 7. Recruiter Performance (This Month) -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-success">
                            <i class="fas fa-chart-line text-success"></i> Recruiter Performance
                        </h4>
                        <span class="hr-card-link" style="color: #64748b; cursor: default;">Live Tracking</span>
                    </div>
                    <div class="hr-card-body" style="padding: 0; overflow-x: auto;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>Recruiter</th>
                                    <th class="text-center">Applied</th>
                                    <th class="text-center">Interview</th>
                                    <th class="text-center">Offered</th>
                                    <th class="text-center">Joined</th>
                                    <th class="text-center">Conversion</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recruiter_performance as $rp)
                                    <tr>
                                        <td>
                                            <div class="user-cell">
                                                <div class="avatar">{{ strtoupper(substr($rp['name'], 0, 1)) }}</div>
                                                <span>{{ $rp['name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center">{{ $rp['applied'] }}</td>
                                        <td class="text-center">{{ $rp['interview'] }}</td>
                                        <td class="text-center">{{ $rp['offered'] }}</td>
                                        <td class="text-center">{{ $rp['joined'] }}</td>
                                        <td class="text-center">
                                            <span class="hr-badge-rating">{{ $rp['conversion'] }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted" style="padding: 24px 10px;">
                                            <i class="fas fa-user-tie fa-2x" style="color: #cbd5e1; margin-bottom: 6px;"></i>
                                            <p style="margin: 0; font-size: 12px;">No recruiter assignments recorded yet.</p>
                                            <small style="color: #94a3b8;">When candidates are assigned to HR coordinators, conversion metrics will appear here automatically.</small>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 8. Employee Performance (YTD) -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="fas fa-chart-pie text-primary"></i> Employee Performance (YTD)
                        </h4>
                    </div>
                    <div class="hr-card-body">
                        <div class="hr-donut-container">
                            <div class="hr-donut-chart-wrap">
                                <canvas id="performanceDonutChart"></canvas>
                                <div class="hr-donut-center-text">
                                    <div class="hr-donut-center-number">{{ $total_employees }}</div>
                                    <div class="hr-donut-center-label">Employees</div>
                                </div>
                            </div>
                            <ul class="hr-legend-list">
                                @foreach($perf_stats as $p_label => $p_data)
                                    <li class="hr-legend-item">
                                        <span class="hr-legend-label">
                                            <span class="hr-dot" style="background: {{ $p_data['color'] }};"></span> {{ $p_label }}
                                        </span>
                                        <span class="hr-legend-val">{{ $p_data['count'] }} ({{ $p_data['pct'] }}%)</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 9. Top Performers (This Quarter) -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title" style="color: #d97706;">
                            <i class="fas fa-trophy" style="color: #f59e0b;"></i> Top Performers
                        </h4>
                        <a href="{{ route('performance.index') }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body" style="padding: 0;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Employee</th>
                                    <th>Dept</th>
                                    <th class="text-right">Rating</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($top_performers as $tp)
                                    <tr>
                                        <td><strong>{{ $tp['rank'] }}</strong></td>
                                        <td>
                                            <div class="user-cell">
                                                <div class="avatar">{{ strtoupper(substr($tp['name'], 0, 1)) }}</div>
                                                <span>{{ $tp['name'] }}</span>
                                            </div>
                                        </td>
                                        <td><small class="text-muted">{{ $tp['department'] }}</small></td>
                                        <td class="text-right">
                                            <span class="hr-badge-rating">{{ $tp['rating'] }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted" style="padding: 20px 10px;">
                                            <p style="margin: 0; font-size: 12px;">No performance ratings submitted yet.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 4: Work Anniversaries | Admin Requests Status | Pending Approvals -->
        <div class="row">
            <!-- 10. Upcoming Work Anniversaries -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-warning">
                            <i class="fas fa-award text-warning"></i> Work Anniversaries (Month)
                        </h4>
                        <span class="hr-card-link" style="color: #64748b; cursor: default;">Celebration</span>
                    </div>
                    <div class="hr-card-body" style="padding: 0;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th class="text-center">Years</th>
                                    <th>Dept</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($anniversaries as $anni)
                                    <tr>
                                        <td><strong>{{ $anni['date'] }}</strong></td>
                                        <td>
                                            <div class="user-cell">
                                                <div class="avatar">{{ strtoupper(substr($anni['name'], 0, 1)) }}</div>
                                                <span>{{ $anni['name'] }}</span>
                                            </div>
                                        </td>
                                        <td class="text-center"><span class="badge" style="background: #e2e8f0; color: #1e293b;">{{ $anni['years'] }}</span></td>
                                        <td><small class="text-muted">{{ $anni['department'] }}</small></td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted" style="padding: 20px 10px;">
                                            <p style="margin: 0; font-size: 12px;">No work anniversaries this month.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 11. Admin Requests Status -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-info">
                            <i class="fas fa-tasks text-info"></i> Admin Requests Status
                        </h4>
                        <a href="{{ action([\Modules\Essentials\Http\Controllers\ToDoController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body">
                        <div class="hr-donut-container">
                            <div class="hr-donut-chart-wrap">
                                <canvas id="adminRequestsChart"></canvas>
                                <div class="hr-donut-center-text">
                                    <div class="hr-donut-center-number">{{ $admin_requests['total'] }}</div>
                                    <div class="hr-donut-center-label">Requests</div>
                                </div>
                            </div>
                            <ul class="hr-legend-list">
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #10b981;"></span> Closed
                                    </span>
                                    <span class="hr-legend-val">
                                        {{ $admin_requests['closed'] }} 
                                        ({{ $admin_requests['total'] > 0 ? round(($admin_requests['closed'] / $admin_requests['total']) * 100) : 0 }}%)
                                    </span>
                                </li>
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #3b82f6;"></span> In Progress
                                    </span>
                                    <span class="hr-legend-val">
                                        {{ $admin_requests['in_progress'] }} 
                                        ({{ $admin_requests['total'] > 0 ? round(($admin_requests['in_progress'] / $admin_requests['total']) * 100) : 0 }}%)
                                    </span>
                                </li>
                                <li class="hr-legend-item">
                                    <span class="hr-legend-label">
                                        <span class="hr-dot" style="background: #ef4444;"></span> Pending
                                    </span>
                                    <span class="hr-legend-val">
                                        {{ $admin_requests['pending'] }} 
                                        ({{ $admin_requests['total'] > 0 ? round(($admin_requests['pending'] / $admin_requests['total']) * 100) : 0 }}%)
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 12. Pending Approvals -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-danger">
                            <i class="fas fa-file-invoice text-danger"></i> Pending Approvals
                        </h4>
                        <a href="{{ action([\Modules\Essentials\Http\Controllers\EssentialsLeaveController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body" style="padding: 0;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Employee</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th class="text-right">Days</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pending_approvals as $pa)
                                    <tr>
                                        <td><strong>{{ $pa['date'] }}</strong></td>
                                        <td>{{ $pa['name'] }}</td>
                                        <td><span class="badge" style="background: #e0f2fe; color: #0369a1;">{{ $pa['type'] }}</span></td>
                                        <td><span class="hr-badge-status-pending">{{ $pa['status'] }}</span></td>
                                        <td class="text-right font-weight-bold" style="color: #dc2626;">{{ $pa['days'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted" style="padding: 20px 10px;">
                                            <i class="fas fa-check-circle fa-2x" style="color: #86efac; margin-bottom: 6px;"></i>
                                            <p style="margin: 0; font-size: 12px;">No pending approvals! All clear.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Row 5: Training & Development | Compliance & Documents | Alerts & Notifications -->
        <div class="row">
            <!-- 13. Training & Development -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-primary">
                            <i class="fas fa-graduation-cap text-primary"></i> Training & Development
                        </h4>
                        <span class="hr-card-link" style="color: #64748b; cursor: default;">Monthly</span>
                    </div>
                    <div class="hr-card-body" style="padding: 0;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>Training Program</th>
                                    <th class="text-center">Attended</th>
                                    <th class="text-center">Planned</th>
                                    <th class="text-right">%</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($trainings as $tr)
                                    <tr>
                                        <td><strong>{{ $tr['program'] }}</strong></td>
                                        <td class="text-center">{{ $tr['attended'] }}</td>
                                        <td class="text-center">{{ $tr['planned'] }}</td>
                                        <td class="text-right">
                                            <span class="badge" style="background: #dbeafe; color: #1e40af; font-weight: 700;">
                                                {{ $tr['pct'] }}%
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 14. Compliance & Document Expiry -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-success">
                            <i class="fas fa-shield-alt text-success"></i> Compliance & Documents
                        </h4>
                        <a href="{{ action([\Modules\Essentials\Http\Controllers\DocumentController::class, 'index']) }}" class="hr-card-link">View All</a>
                    </div>
                    <div class="hr-card-body" style="padding: 0;">
                        <table class="hr-table">
                            <thead>
                                <tr>
                                    <th>Document</th>
                                    <th class="text-center">Expiring Soon</th>
                                    <th class="text-center">Expired</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($compliance as $cm)
                                    <tr>
                                        <td><strong>{{ $cm['document'] }}</strong></td>
                                        <td class="text-center">
                                            @if($cm['expiring_soon'] > 0)
                                                <span class="badge" style="background: #fef3c7; color: #b45309; font-weight: 700;">
                                                    {{ $cm['expiring_soon'] }}
                                                </span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @if($cm['expired'] > 0)
                                                <span class="badge" style="background: #fee2e2; color: #b91c1c; font-weight: 700;">
                                                    {{ $cm['expired'] }}
                                                </span>
                                            @else
                                                <span class="text-muted">0</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 15. Alerts & Notifications -->
            <div class="col-lg-4 col-md-6 col-sm-12">
                <div class="hr-card">
                    <div class="hr-card-header">
                        <h4 class="hr-card-title text-warning">
                            <i class="fas fa-bell text-warning"></i> Alerts & Notifications
                        </h4>
                        <span class="hr-card-link" style="color: #64748b; cursor: default;">Live Feed</span>
                    </div>
                    <div class="hr-card-body" style="padding-top: 6px;">
                        @foreach($alerts as $alert)
                            <div class="hr-alert-item">
                                <div class="hr-alert-left">
                                    <div class="hr-alert-icon" style="background: rgba(0,0,0,0.05); color: {{ $alert['color'] }};">
                                        <i class="fas {{ $alert['icon'] }}"></i>
                                    </div>
                                    <span>{{ $alert['text'] }}</span>
                                </div>
                                <span class="hr-alert-badge">{{ $alert['time'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
        <!-- Half Leave Today Modal -->
        <div class="modal fade" id="halfLeaveTodayModal" tabindex="-1" role="dialog" aria-labelledby="halfLeaveTodayModalLabel">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="halfLeaveTodayModalLabel">
                            <i class="fas fa-adjust"></i> Half-Day Leaves Today ({{ $half_leave_today ?? 0 }})
                        </h4>
                    </div>
                    <div class="modal-body">
                        @if(!empty($half_leave_today_list) && $half_leave_today_list->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Employee</th>
                                            <th>Leave Type</th>
                                            <th>Leave Days</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($half_leave_today_list as $idx => $hl)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>{{ optional($hl->user)->user_full_name ?? 'N/A' }}</td>
                                                <td>{{ optional($hl->leave_type)->leave_type ?? '-' }}</td>
                                                <td>{{ $hl->leave_days }}</td>
                                                <td>{{ $hl->reason ?: '-' }}</td>
                                                <td><span class="label label-success">{{ ucfirst($hl->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted text-center" style="margin: 20px 0;">No half-day leaves today.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
@endsection

@section('javascript')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
    // 1. Employee Attendance Donut Chart
    const attendanceCtx = document.getElementById('attendanceDonutChart').getContext('2d');
    new Chart(attendanceCtx, {
        type: 'doughnut',
        data: {
            labels: ['Present', 'On Leave', 'Absent', 'Work From Home'],
            datasets: [{
                data: [
                    {{ $present_today }}, 
                    {{ $on_leave_today }}, 
                    {{ $absent_today }}, 
                    {{ $wfh_today }}
                ],
                backgroundColor: ['#10b981', '#f59e0b', '#ef4444', '#64748b'],
                borderWidth: 2,
                borderColor: '#ffffff',
                cutout: '72%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(ctx) {
                            return ctx.label + ': ' + ctx.raw;
                        }
                    }
                }
            }
        }
    });

    // 2. Department-wise Headcount Bar Chart
    const deptCtx = document.getElementById('deptHeadcountChart').getContext('2d');
    @php
        $dept_labels = array_map(function($d) { return $d['name']; }, $department_stats);
        $male_data = array_map(function($d) { return $d['male']; }, $department_stats);
        $female_data = array_map(function($d) { return $d['female']; }, $department_stats);
    @endphp
    new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: {!! json_encode(count($dept_labels) > 0 ? $dept_labels : ['IT', 'Sales', 'HR', 'Finance', 'Operations', 'Admin']) !!},
            datasets: [
                {
                    label: 'Male',
                    data: {!! json_encode(count($male_data) > 0 ? $male_data : [25, 20, 5, 6, 18, 8]) !!},
                    backgroundColor: '#3b82f6',
                    borderRadius: 4
                },
                {
                    label: 'Female',
                    data: {!! json_encode(count($female_data) > 0 ? $female_data : [20, 18, 5, 6, 10, 7]) !!},
                    backgroundColor: '#ec4899',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                x: {
                    stacked: true,
                    grid: { display: false },
                    ticks: { font: { size: 10 } }
                },
                y: {
                    stacked: true,
                    grid: { color: '#f1f5f9' },
                    beginAtZero: true,
                    ticks: { font: { size: 10 } }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    // 3. Employee Performance Donut Chart
    const perfCtx = document.getElementById('performanceDonutChart').getContext('2d');
    new Chart(perfCtx, {
        type: 'doughnut',
        data: {
            labels: ['Excellent', 'Good', 'Average', 'Below Average'],
            datasets: [{
                data: [
                    {{ $perf_stats['Excellent']['count'] }},
                    {{ $perf_stats['Good']['count'] }},
                    {{ $perf_stats['Average']['count'] }},
                    {{ $perf_stats['Below Average']['count'] }}
                ],
                backgroundColor: ['#10b981', '#3b82f6', '#f59e0b', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff',
                cutout: '72%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            }
        }
    });

    // 4. Admin Requests Status Donut Chart
    const requestsCtx = document.getElementById('adminRequestsChart').getContext('2d');
    new Chart(requestsCtx, {
        type: 'doughnut',
        data: {
            labels: ['Closed', 'In Progress', 'Pending'],
            datasets: [{
                data: [
                    {{ $admin_requests['closed'] }},
                    {{ $admin_requests['in_progress'] }},
                    {{ $admin_requests['pending'] }}
                ],
                backgroundColor: ['#10b981', '#3b82f6', '#ef4444'],
                borderWidth: 2,
                borderColor: '#ffffff',
                cutout: '72%'
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false }
            }
        }
    });
});

// Quick Search across tables and cards
function filterHrDashboard(query) {
    const term = query.toLowerCase().trim();
    if (!term) {
        $('.hr-table tbody tr').show();
        $('.hr-birthday-item').show();
        $('.hr-alert-item').show();
        return;
    }
    $('.hr-table tbody tr').each(function() {
        const text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(term) > -1);
    });
    $('.hr-birthday-item').each(function() {
        const text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(term) > -1);
    });
    $('.hr-alert-item').each(function() {
        const text = $(this).text().toLowerCase();
        $(this).toggle(text.indexOf(term) > -1);
    });
}
</script>
        <!-- Half Leave Today Modal -->
        <div class="modal fade" id="halfLeaveTodayModal" tabindex="-1" role="dialog" aria-labelledby="halfLeaveTodayModalLabel">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        <h4 class="modal-title" id="halfLeaveTodayModalLabel">
                            <i class="fas fa-adjust"></i> Half-Day Leaves Today ({{ $half_leave_today ?? 0 }})
                        </h4>
                    </div>
                    <div class="modal-body">
                        @if(!empty($half_leave_today_list) && $half_leave_today_list->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Employee</th>
                                            <th>Leave Type</th>
                                            <th>Leave Days</th>
                                            <th>Reason</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($half_leave_today_list as $idx => $hl)
                                            <tr>
                                                <td>{{ $idx + 1 }}</td>
                                                <td>{{ optional($hl->user)->user_full_name ?? 'N/A' }}</td>
                                                <td>{{ optional($hl->leave_type)->leave_type ?? '-' }}</td>
                                                <td>{{ $hl->leave_days }}</td>
                                                <td>{{ $hl->reason ?: '-' }}</td>
                                                <td><span class="label label-success">{{ ucfirst($hl->status) }}</span></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted text-center" style="margin: 20px 0;">No half-day leaves today.</p>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>
@endsection
