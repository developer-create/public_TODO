@extends('layouts.app')
@section('title', __('essentials::lang.company_policies'))

@section('content')
@include('essentials::layouts.nav_hrm')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang('essentials::lang.company_policies')</h1>
</section>

<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-md-12">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">@lang('essentials::lang.manage_company_policies')</h3>
                    <div class="pull-right">
                        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#policy_modal" data-href="{{route('company-policies.create')}}">
                            <i class="fa fa-plus"></i> @lang('essentials::lang.add_policy')
                        </button>
                    </div>
                </div>
                <div class="box-body">
                    <table class="table table-striped table-hover" id="company_policies_table">
                        <thead>
                            <tr>
                                <th>@lang('essentials::lang.policy_name')</th>
                                <th>@lang('essentials::lang.description')</th>
                                <th>@lang('essentials::lang.file_name')</th>
                                <th>@lang('essentials::lang.uploaded_by')</th>
                                <th>@lang('essentials::lang.created_date')</th>
                                <th>@lang('messages.actions')</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Policy Modal -->
    <div class="modal fade" id="policy_modal" tabindex="-1" role="dialog" aria-labelledby="policyModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
            </div>
        </div>
    </div>
</section>

@stop

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        var policy_table = $('#company_policies_table').DataTable({
            processing: true,
            serverSide: true,
            ajax: '{{route("company-policies.index")}}',
            columnDefs: [{
                'targets': [0],
                'orderable': true,
            }],
            columns: [
                {data: 'name', name: 'name'},
                {data: 'description', name: 'description'},
                {data: 'file_name', name: 'file_name'},
                {data: 'uploaded_by', name: 'uploaded_by'},
                {data: 'created_at', name: 'created_at'},
                {data: 'action', name: 'action', orderable: false, searchable: false},
            ]
        });

        // Add button click handler
        $('button[data-toggle="modal"][data-target="#policy_modal"]').click(function() {
            var href = $(this).data('href');
            $.get(href, function(data) {
                $('#policy_modal .modal-content').html(data);
            });
        });

        // Edit button handler
        $(document).on('click', '.btn-modal', function(e) {
            e.preventDefault();
            var href = $(this).data('href');
            $.get(href, function(data) {
                $('#policy_modal .modal-content').html(data);
                $('#policy_modal').modal('show');
            });
        });

        // Delete button handler
        $(document).on('click', '.delete_policy', function(e) {
            e.preventDefault();
            if (confirm('@lang("messages.confirm_delete")')) {
                var url = $(this).data('href');
                $.post(url, {_method: 'DELETE', _token: '{{csrf_token()}}'}, function(result) {
                    if (result.success) {
                        policy_table.ajax.reload();
                        toastr.success(result.msg);
                    } else {
                        toastr.error(result.msg);
                    }
                });
            }
        });

        // Modal form submit
        $(document).on('submit', '#policy_form', function(e) {
            e.preventDefault();
            var formData = new FormData(this);
            $.ajax({
                url: $(this).attr('action'),
                type: $(this).attr('method'),
                data: formData,
                processData: false,
                contentType: false,
                success: function(result) {
                    if (result.success) {
                        $('#policy_modal').modal('hide');
                        policy_table.ajax.reload();
                        toastr.success(result.msg);
                    } else {
                        toastr.error(result.msg);
                    }
                },
                error: function(xhr) {
                    toastr.error('@lang("messages.something_went_wrong")');
                }
            });
        });
    });
</script>
@endsection
