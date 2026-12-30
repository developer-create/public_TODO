@if(auth()->check() && \App\Utils\DepartmentChecklistUtil::tablesReady())
@php
    $__chk_user = auth()->user();
    $__chk_bid = (int) (session('user.business_id') ?: session('business.id') ?: $__chk_user->business_id);
    $__chk_popup = \App\Utils\DepartmentChecklistUtil::getDuePopupDataForUser($__chk_user, $__chk_bid);
    $__chk_today_key = date('Y-m-d');
    if (($__chk_popup['total'] ?? 0) > 0) {
        \App\Utils\DepartmentChecklistUtil::dispatchDueRemindersForUser($__chk_user, $__chk_bid);
    }
@endphp

@if(($__chk_popup['total'] ?? 0) > 0)
<div class="modal fade" id="department_checklist_reminder_modal" tabindex="-1" role="dialog" aria-labelledby="deptChecklistReminderTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden; border: none; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.28);">
            <div style="background: linear-gradient(135deg, #1e3a8a 0%, #7c3aed 100%); padding: 18px 22px; color: #ffffff; position: relative;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.9; position: absolute; right: 16px; top: 14px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 id="deptChecklistReminderTitle" style="margin: 0; font-weight: 700; font-size: 18px;">
                    <i class="fas fa-calendar-check" style="margin-right: 8px;"></i>
                    Monthly Checklist Reminders — {{ date('F Y') }} ({{ $__chk_popup['total'] }})
                </h4>
                <div style="font-size: 13px; opacity: 0.92; margin-top: 4px;">
                    Hello {{ $__chk_user->first_name }}, these monthly HR / Admin / Operations checklists are due today, upcoming, or overdue ({{ date('d M Y') }}).
                </div>
            </div>

            <div class="modal-body" style="padding: 18px 22px; max-height: 62vh; overflow-y: auto; background: #ffffff; color: #1e293b;">
                @foreach([
                    ['title' => 'Overdue Checklists', 'items' => $__chk_popup['overdue'], 'badge' => 'danger', 'icon' => 'fa-exclamation-triangle'],
                    ['title' => 'Due Today (' . date('d-m-Y') . ')', 'items' => $__chk_popup['due_today'], 'badge' => 'warning', 'icon' => 'fa-clock'],
                    ['title' => 'Upcoming Tomorrow', 'items' => $__chk_popup['upcoming'], 'badge' => 'info', 'icon' => 'fa-calendar-day'],
                ] as $section)
                    @if($section['items']->isNotEmpty())
                        <h5 style="margin: 8px 0 8px; font-weight: 700;">
                            <i class="fas {{ $section['icon'] }} text-{{ $section['badge'] }}"></i>
                            {{ $section['title'] }} ({{ $section['items']->count() }})
                        </h5>
                        <div class="table-responsive" style="margin-bottom: 14px;">
                            <table class="table table-bordered table-condensed table-striped" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th>Dept</th>
                                        <th>Task</th>
                                        <th>Module</th>
                                        <th>Due Date</th>
                                        <th>Priority</th>
                                        <th>Status</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($section['items'] as $ci)
                                        <tr>
                                            <td><span class="label label-primary">{{ $ci->department }}</span></td>
                                            <td>
                                                <strong>{{ $ci->title }}</strong>
                                                @if($ci->proof_required)
                                                    <div style="font-size:11px; color:#64748b;">Proof: {{ $ci->proof_required }}</div>
                                                @endif
                                            </td>
                                            <td>{{ $ci->module_name ?: '-' }}</td>
                                            <td><strong>{{ $ci->due_date ? $ci->due_date->format('d-m-Y') : '-' }}</strong></td>
                                            <td>
                                                <span class="label label-{{ $ci->priority === 'High' ? 'danger' : ($ci->priority === 'Medium' ? 'warning' : 'success') }}">{{ $ci->priority }}</span>
                                            </td>
                                            <td><span class="label label-default">{{ $ci->status }}</span></td>
                                            <td>
                                                <a href="{{ route('checklists.show', $ci->id) }}" class="btn btn-primary btn-xs">
                                                    <i class="fa fa-eye"></i> Open
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endforeach
            </div>

            <div class="modal-footer" style="background: #f8fafc;">
                <a href="{{ route('checklists.index') }}" class="btn btn-primary">
                    <i class="fas fa-clipboard-check"></i> Go to Checklists Module
                </a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Remind Later</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modalEl = document.getElementById('department_checklist_reminder_modal');
    if (!modalEl || typeof $ === 'undefined') return;

    var key = 'akalp_chk_popup_{{ (int) $__chk_user->id }}_{{ $__chk_today_key }}';
    var alreadyShownToday = false;
    try {
        alreadyShownToday = sessionStorage.getItem(key) === '1';
    } catch (e) {}

    var leadModal = document.getElementById('lead_pending_tasks_modal');
    if (!alreadyShownToday) {
        if (leadModal) {
            $(leadModal).one('hidden.bs.modal', function() {
                $(modalEl).modal('show');
                try { sessionStorage.setItem(key, '1'); } catch (e) {}
            });
        } else {
            $(modalEl).modal('show');
            try { sessionStorage.setItem(key, '1'); } catch (e) {}
        }
    }

    $(modalEl).on('hidden.bs.modal', function() {
        try { sessionStorage.setItem(key, '1'); } catch (e) {}
    });
});
</script>
@endif
@endif
