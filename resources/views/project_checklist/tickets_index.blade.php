@extends('layouts.app')
@section('title', __('All Tickets'))

@section('content')
<section class="content-header">
    <h1>@lang('All Tickets')
        <small>@lang('Project ticket/error listing')</small>
    </h1>
</section>

<section class="content">
    @if(!empty($my_tickets_only))
        <div class="alert alert-info">
            @lang('Showing tickets created by you or assigned to you')
            @if(!empty($ticket_status))
                — @lang('Status'): <strong>{{ $ticket_status === 'closed' ? __('Closed') : __('Open') }}</strong>
            @endif
            <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'ticketsIndex']) }}" class="pull-right">@lang('Show all tickets')</a>
        </div>
    @endif
    @component('components.widget', ['class' => 'box-primary', 'title' => __('Tickets')])
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="project_tickets_table">
                <thead>
                    <tr>
                        <th>@lang('Ticket Code')</th>
                        <th>@lang('Project')</th>
                        <th>@lang('Task')</th>
                        <th>@lang('Title')</th>
                        <th>@lang('Brief description')</th>
                        <th>@lang('Issue date')</th>
                        <th>@lang('Status')</th>
                        <th>@lang('Assigned to')</th>
                        <th>@lang('Reported by')</th>
                        <th>@lang('Tags')</th>
                        <th>@lang('File')</th>
                        <th>@lang('Logged at')</th>
                        <th>@lang('Action')</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tickets as $tk)
                        @php
                            $status = $tk->status === 'closed'
                                ? __('Closed')
                                : (($tk->status === 'in_review') ? __('In Review') : __('Open'));
                            $statusClass = $tk->status === 'closed'
                                ? 'label-default'
                                : (($tk->status === 'in_review') ? 'label-warning' : 'label-info');
                            $task = $tk->task;
                            $project = $task ? $task->project : null;
                        @endphp
                        <tr>
                            <td><span class="label label-primary">{{ $tk->ticket_code }}</span></td>
                            <td>{{ $project->project_name ?? '-' }}</td>
                            <td>{{ $task->task_name ?? '-' }}</td>
                            <td>{{ $tk->title }}</td>
                            <td style="white-space: pre-wrap;">{{ $tk->brief_description ?? '-' }}</td>
                            <td>{{ $tk->issue_at ? $tk->issue_at->format('d/m/Y H:i') : '-' }}</td>
                            <td><span class="label {{ $statusClass }}">{{ $status }}</span></td>
                            <td>
                                @if($tk->assignedTo)
                                    {{ $tk->assignedTo->user_full_name ?? trim(($tk->assignedTo->surname ?? '') . ' ' . ($tk->assignedTo->first_name ?? '') . ' ' . ($tk->assignedTo->last_name ?? '')) }}
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $tk->createdBy->user_full_name ?? '-' }}</td>
                            <td>
                                @if(!empty($tk->tags) && $tk->tags->count() > 0)
                                    @foreach($tk->tags as $tag)
                                        <span class="label" style="background-color: {{ $tag->color ?: '#3c8dbc' }} !important; color: #fff; margin-right: 4px;">{{ $tag->name }}</span>
                                    @endforeach
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                @if(!empty($tk->file_path))
                                    <a href="{{ route('project-tickets.download-file', ['ticket_id' => $tk->id]) }}" class="btn btn-xs btn-primary" target="_blank">
                                        <i class="fa fa-download"></i> @lang('File')
                                    </a>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $tk->created_at ? $tk->created_at->format('d/m/Y H:i') : '-' }}</td>
                            <td>
                                @if($task)
                                    <a href="{{ action([\App\Http\Controllers\ProjectChecklistController::class, 'showTaskView'], [$task->id]) }}"
                                       class="btn btn-xs btn-info" title="@lang('Task view')">
                                        <i class="fa fa-eye"></i> @lang('View')
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endcomponent
</section>
@endsection

@push('js')
<script type="text/javascript">
    $(document).ready(function () {
        $('#project_tickets_table').DataTable({
            processing: true,
            order: [[11, 'desc']]
        });
    });
</script>
@endpush
