@if(auth()->check() && session()->pull('show_lead_pending_tasks_popup'))
@php
    $__lead_uid = (int) auth()->id();
    $__lead_bid = (int) (session('user.business_id') ?: session('business.id') ?: auth()->user()->business_id);

    // 1. Unread Team Chat task reminder notifications sent to this user
    $__unread_task_chats = collect();
    if (class_exists(\Modules\Essentials\Entities\EssentialsMessageRecipient::class)) {
        try {
            $__unread_task_chats = \Modules\Essentials\Entities\EssentialsMessageRecipient::where('essentials_message_recipients.user_id', $__lead_uid)
                ->where('essentials_message_recipients.is_read', false)
                ->join('essentials_messages', 'essentials_message_recipients.message_id', '=', 'essentials_messages.id')
                ->leftJoin('users as senders', 'essentials_messages.user_id', '=', 'senders.id')
                ->where('essentials_messages.business_id', $__lead_bid)
                ->where('essentials_messages.message', 'like', '%Task Completion Reminder%')
                ->orderByDesc('essentials_messages.created_at')
                ->limit(10)
                ->select(
                    'essentials_messages.id',
                    'essentials_messages.message',
                    'essentials_messages.created_at',
                    'senders.first_name as sender_first_name',
                    'senders.last_name as sender_last_name'
                )
                ->get();
        } catch (\Throwable $e) {
            $__unread_task_chats = collect();
        }
    }

    // 2. Pending / In-Review tasks assigned to this user
    $__lead_pending_tasks = collect();
    if (class_exists(\App\ProjectTask::class)) {
        try {
            $__lead_pending_tasks = \App\ProjectTask::with(['project', 'assignedUser'])
                ->where('status', 0)
                ->whereHas('project', function ($q) use ($__lead_bid) {
                    $q->where('business_id', $__lead_bid);
                })
                ->where(function ($q) use ($__lead_uid) {
                    $q->where('user_id', $__lead_uid)
                      ->orWhereHas('users', function ($uq) use ($__lead_uid) {
                          $uq->where('users.id', $__lead_uid);
                      });
                })
                ->orderByRaw("CASE WHEN review_status = 'in_review' THEN 0 ELSE 1 END")
                ->orderBy('end_date', 'asc')
                ->limit(15)
                ->get();
        } catch (\Throwable $e) {
            $__lead_pending_tasks = collect();
        }
    }

    $__total_lead_alerts = $__unread_task_chats->count() + $__lead_pending_tasks->count();
@endphp

@if($__total_lead_alerts > 0)
<div class="modal fade" id="lead_pending_tasks_modal" tabindex="-1" role="dialog" aria-labelledby="leadPendingTasksTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 16px; overflow: hidden; border: none; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.28);">
            <div style="background: linear-gradient(135deg, #245b80 0%, #f5365c 100%); padding: 20px 24px; color: #ffffff; position: relative;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.9; position: absolute; right: 16px; top: 14px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 id="leadPendingTasksTitle" style="margin: 0; font-weight: 700; font-size: 18px;">
                    <i class="fas fa-bell" style="margin-right: 8px;"></i>
                    Pending Task Notifications ({{ $__total_lead_alerts }})
                </h4>
                <div style="font-size: 13px; opacity: 0.92; margin-top: 4px;">
                    Hello {{ auth()->user()->first_name }}, you have pending tasks and review reminders requiring your attention.
                </div>
            </div>

            <div class="modal-body" style="padding: 20px 24px; max-height: 65vh; overflow-y: auto; background: #ffffff;">
                @if($__unread_task_chats->isNotEmpty())
                    <h5 style="margin: 0 0 10px; font-weight: 700; color: #020254;">
                        <i class="fas fa-comment-dots text-danger"></i> New Team Chat Reminders ({{ $__unread_task_chats->count() }})
                    </h5>
                    <div style="margin-bottom: 18px;">
                        @foreach($__unread_task_chats as $chat)
                            @php
                                $senderName = trim(($chat->sender_first_name ?? '') . ' ' . ($chat->sender_last_name ?? ''));
                                $cleanMsg = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', (string) $chat->message)));
                            @endphp
                            <div style="background: #fff7ed; border: 1px solid #fed7aa; border-left: 4px solid #f5365c; border-radius: 8px; padding: 10px 12px; margin-bottom: 8px;">
                                <div style="font-size: 12px; color: #64748b; margin-bottom: 4px;">
                                    <strong>{{ $senderName !== '' ? $senderName : 'Team Member' }}</strong>
                                    &middot; {{ \Carbon\Carbon::parse($chat->created_at)->diffForHumans() }}
                                </div>
                                <div style="font-size: 13px; color: #1e293b; word-break: break-word;">{{ $cleanMsg }}</div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if($__lead_pending_tasks->isNotEmpty())
                    <h5 style="margin: 0 0 10px; font-weight: 700; color: #020254;">
                        <i class="fas fa-tasks text-primary"></i> Your Pending &amp; In-Review Tasks ({{ $__lead_pending_tasks->count() }})
                    </h5>
                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed table-striped" style="margin-bottom: 0;">
                            <thead>
                                <tr>
                                    <th>Task Name</th>
                                    <th>Project</th>
                                    <th>Assignee</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($__lead_pending_tasks as $pt)
                                    @php
                                        $isInReview = ($pt->review_status === 'in_review') || (($pt->task_status_text ?? '') === 'in_review');
                                        $isOverdue = !empty($pt->end_date) && \Carbon\Carbon::parse($pt->end_date)->lt(\Carbon\Carbon::today());
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $pt->task_name }}</strong></td>
                                        <td>{{ optional($pt->project)->project_name ?? '-' }}</td>
                                        <td>{{ optional($pt->assignedUser)->user_full_name ?? '-' }}</td>
                                        <td>
                                            @if($isInReview)
                                                <span class="label bg-yellow">In Review</span>
                                            @elseif($isOverdue)
                                                <span class="label bg-red">Overdue</span>
                                            @else
                                                <span class="label bg-light-blue">Pending</span>
                                            @endif
                                        </td>
                                        <td>
                                            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$pt->id]) }}" class="btn btn-xs btn-primary">
                                                <i class="fas fa-eye"></i> Open Task
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0;">
                @if($__unread_task_chats->isNotEmpty())
                    <a href="{{ route('chat.index') }}" class="btn btn-info">
                        <i class="fas fa-comments"></i> Open Team Chat
                    </a>
                @endif
                <button type="button" class="btn btn-primary" data-dismiss="modal">Got It</button>
            </div>
        </div>
    </div>
</div>
<script type="text/javascript">
    $(document).ready(function() {
        setTimeout(function() {
            $('#lead_pending_tasks_modal').modal('show');
        }, 350);
    });
</script>
@endif
@endif
