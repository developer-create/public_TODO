@extends('layouts.app')

@section('title', __('crm::lang.view_lead'))

@section('content')
@include('crm::layouts.nav')
<section class="content no-print">
    <div class="row no-print">
        <div class="col-md-4">
            <h3>@lang('crm::lang.view_lead')</h3>
        </div>
        <div class="col-md-4 col-xs-12 mt-15 pull-right">
            {!! Form::select('lead_id', $leads, $contact->id , ['class' => 'form-control select2', 'id' => 'lead_id']); !!}
        </div>
    </div><br>
    <div class="row">
        <div class="col-md-12">
            <div class="box box-solid">
                <div class="box-body">
                    @include('crm::lead.partial.lead_info')
                </div>
            </div>
        </div>
    </div>
	<div class="row">
        <div class="col-md-12">
            <div class="nav-tabs-custom">
                <ul class="nav nav-tabs nav-justified">
                    <li class="active">
                        <a href="#lead_schedule" data-toggle="tab" aria-expanded="true">
                            <i class="fas fa fa-calendar-check"></i>
                            @lang('crm::lang.schedule')
                        </a>
                    </li>
                    <li>
                        <a href="#documents_and_notes" data-toggle="tab" aria-expanded="true">
                            <i class="fas fa-file-image"></i>
                            @lang('crm::lang.documents_and_notes')
                        </a>
                    </li>

                    @if(!empty($contact_view_tabs))
                        @foreach($contact_view_tabs as $key => $tabs)
                            @foreach ($tabs as $index => $value)
                                @if(!empty($value['tab_menu_path']))
                                    @php
                                        $tab_data = !empty($value['tab_data']) ? $value['tab_data'] : [];
                                    @endphp
                                    @include($value['tab_menu_path'], $tab_data)
                                @endif
                            @endforeach
                        @endforeach
                    @endif
                </ul>
                <div class="tab-content">
                    <div class="tab-pane active" id="lead_schedule">
                        @include('crm::lead.partial.lead_schedule')
                    </div>
                    <!-- model id like project_id, user_id -->
                    <input type="hidden" name="notable_id" id="notable_id" value="{{$contact->id}}">
                    <!-- model name like App\User -->
                    <input type="hidden" name="notable_type" id="notable_type" value="App\Contact">
                    <div class="tab-pane document_note_body" id="documents_and_notes">
                    </div>

                    @if(!empty($contact_view_tabs))
                        @foreach($contact_view_tabs as $key => $tabs)
                            @foreach ($tabs as $index => $value)
                                @if(!empty($value['tab_content_path']))
                                    @php
                                        $tab_data = !empty($value['tab_data']) ? $value['tab_data'] : [];
                                    @endphp
                                    @include($value['tab_content_path'], $tab_data)
                                @endif
                            @endforeach
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
<div class="modal fade schedule" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
</div>
<div class="modal fade edit_schedule" tabindex="-1" role="dialog"></div>
<div class="modal fade schedule_log_modal" tabindex="-1" role="dialog"></div>
<div class="modal fade view_modal" tabindex="-1" role="dialog"></div>
@include('ledger_discount.create')
@endsection
@section('javascript')
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
    @includeIf('documents_and_notes.document_and_note_js')
    <script type="text/javascript">
        // Fallback: define initializeLeadScheduleDatatable if crm.js failed to load (e.g. returned HTML)
        if (typeof window.initializeLeadScheduleDatatable === 'undefined') {
            window.initializeLeadScheduleDatatable = function() {
                if (typeof lead_schedule_datatable !== 'undefined') {
                    lead_schedule_datatable.ajax.reload();
                    return;
                }
                var url = $("#lead_schedule_table").data('url') || "{{ url('/crm/lead-follow-ups') }}";
                var lead_id = $("#followup_lead_id").val();
                if (!lead_id) return;
                lead_schedule_datatable = $("#lead_schedule_table").DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: { url: url, data: function(d) { d.lead_id = $("#followup_lead_id").val(); } },
                    columnDefs: [{ targets: [0, 6], orderable: false, searchable: false }],
                    aaSorting: [[1, 'desc']],
                    columns: [
                        { data: 'action', name: 'action' },
                        { data: 'title', name: 'title' },
                        { data: 'status', name: 'status' },
                        { data: 'schedule_type', name: 'schedule_type' },
                        { data: 'start_datetime', name: 'start_datetime' },
                        { data: 'end_datetime', name: 'end_datetime' },
                        { data: 'users', name: 'users' }
                    ]
                });
            };
        }
        $(document).ready(function() {
            if (typeof initializeLeadScheduleDatatable === 'function') {
                initializeLeadScheduleDatatable();
            }
        });

        $('#lead_id').change( function() {
            if ($(this).val()) {
                window.location = "{{url('/crm/leads')}}/" + $(this).val();
            }
        });

        // Lead page: handle Add + and Action dropdown (run first so they always work)
        (function() {
            function getHref(el) {
                var n = el && (el.closest ? el.closest('[data-href]') : $(el).closest('[data-href]')[0]);
                return n ? (n.getAttribute('data-href') || $(n).data('href')) : null;
            }
            function isInLeadSchedule(el) {
                var t = document.getElementById('lead_schedule_table');
                var p = document.getElementById('lead_schedule');
                return (t && t.contains(el)) || (p && p.contains(el));
            }
            document.addEventListener('click', function(e) {
                var target = e.target;
                // Action dropdown links (inside lead follow-up table)
                var link = target.closest ? target.closest('a.view_schedule_log, a.schedule_edit, a.schedule_delete') : $(target).closest('a.view_schedule_log, a.schedule_edit, a.schedule_delete')[0];
                if (link && isInLeadSchedule(link)) {
                    var url = link.getAttribute('data-href') || getHref(link);
                    if (!url) return;
                    e.preventDefault();
                    e.stopPropagation();
                    if (link.classList.contains('view_schedule_log')) {
                        $.ajax({ method: 'GET', url: url, dataType: 'json' })
                            .done(function(res) { if (res && res.success) $('.schedule_log_modal').html(res.log).modal('show'); })
                            .fail(function() { typeof toastr !== 'undefined' && toastr.error('Failed to load follow-up log'); });
                    } else if (link.classList.contains('schedule_edit')) {
                        $.ajax({ method: 'GET', url: url, dataType: 'html', data: { schedule_for: $('#view_type').val() || 'lead' } })
                            .done(function(html) { $('.edit_schedule').html(html).modal('show'); })
                            .fail(function() { typeof toastr !== 'undefined' && toastr.error('Failed to load edit form'); });
                    } else if (link.classList.contains('schedule_delete')) {
                        if (!confirm(typeof LANG !== 'undefined' && LANG.sure ? LANG.sure : 'Are you sure?')) return;
                        $.ajax({ method: 'DELETE', url: url, dataType: 'json', data: { view_type: $('#view_type').val() || 'lead_info' } })
                            .done(function(res) {
                                if (res && res.success) {
                                    $('.edit_schedule').modal('hide');
                                    if (typeof toastr !== 'undefined') toastr.success(res.msg || 'Deleted');
                                    if (typeof initializeLeadScheduleDatatable === 'function') initializeLeadScheduleDatatable();
                                } else if (typeof toastr !== 'undefined') toastr.error((res && res.msg) || 'Error');
                            })
                            .fail(function() { typeof toastr !== 'undefined' && toastr.error('Failed to delete'); });
                    }
                    return;
                }
                // Add + button (inside lead schedule tab)
                var btn = target.closest ? target.closest('.btn-add-schedule') : $(target).closest('.btn-add-schedule')[0];
                if (btn && isInLeadSchedule(btn)) {
                    var addUrl = btn.getAttribute('data-href') || getHref(btn);
                    if (!addUrl) return;
                    e.preventDefault();
                    e.stopPropagation();
                    $.ajax({ method: 'GET', url: addUrl, dataType: 'html' })
                        .done(function(html) { $('.schedule').html(html).modal('show'); })
                        .fail(function() { typeof toastr !== 'undefined' && toastr.error('Failed to load form'); });
                }
            }, true);
        })();
    </script>
@endsection