<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            <h4 class="modal-title">
                @lang('essentials::lang.break_details') —
                @format_datetime($attendance->clock_in_time)
            </h4>
        </div>
        <div class="modal-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('essentials::lang.break_start')</th>
                            <th>@lang('essentials::lang.break_end')</th>
                            <th>@lang('essentials::lang.break_duration')</th>
                            <th>@lang('essentials::lang.break_reason')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($breaks as $break)
                            @php
                                $start = \Carbon\Carbon::parse($break->break_start);
                                $end = !empty($break->break_end) ? \Carbon\Carbon::parse($break->break_end) : null;
                                $duration = $end ? $start->diffForHumans($end, true, true, 2) : __('essentials::lang.on_break_now');
                            @endphp
                            <tr>
                                <td>@format_datetime($break->break_start)</td>
                                <td>
                                    @if($end)
                                        @format_datetime($break->break_end)
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>{{ $duration }}</td>
                                <td>{{ $break->reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted">@lang('essentials::lang.no_breaks_recorded')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>
