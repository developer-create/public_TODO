@extends('layouts.app')
@section('title', __( 'user.users' ))

@section('content')

<!-- Content Header (Page header) -->
<section class="content-header">
    <h1>@lang( 'user.users' )
        <small>@lang( 'user.manage_users' )</small>
    </h1>
    <!-- <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Level</a></li>
        <li class="active">Here</li>
    </ol> -->
</section>

<!-- Main content -->
<section class="content">
    @component('components.filters', ['title' => __('report.filters')])
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('user_status_filter', __('sale.status') . ':') !!}
                {!! Form::select('user_status_filter', ['' => __('lang_v1.all'), 'active' => __('business.is_active'), 'inactive' => __('lang_v1.inactive')], request()->get('status', ''), ['class' => 'form-control select2', 'style' => 'width:100%', 'id' => 'user_status_filter']) !!}
            </div>
        </div>
        <div class="col-md-3">
            <div class="form-group">
                {!! Form::label('user_department_filter', __('essentials::lang.department') . ':') !!}
                {!! Form::select('user_department_filter', $departments, request()->get('department_id', null), ['class' => 'form-control select2', 'style' => 'width:100%', 'placeholder' => __('lang_v1.all'), 'id' => 'user_department_filter']) !!}
            </div>
        </div>
    @endcomponent

    @component('components.widget', ['class' => 'box-primary', 'title' => __( 'user.all_users' )])
        @can('user.create')
            @slot('tool')
                <div class="box-tools">
                    <a class="btn btn-block btn-primary" 
                    href="{{action([\App\Http\Controllers\ManageUserController::class, 'create'])}}" >
                    <i class="fa fa-plus"></i> @lang( 'messages.add' )</a>
                 </div>
            @endslot
        @endcan
        @can('user.view')
            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="users_table">
                    <thead>
                        <tr>
                            <th>@lang( 'business.username' )</th>
                            <th>@lang( 'user.name' )</th>
                            <th>@lang( 'user.role' )</th>
                            <th>@lang( 'business.email' )</th>
                            <th>@lang( 'essentials::lang.department' )</th>
                            <th>@lang( 'user.mobile' )</th>
                            <th>@lang( 'messages.action' )</th>
                        </tr>
                    </thead>
                </table>
            </div>
        @endcan
    @endcomponent

    <div class="modal fade user_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>

</section>
<!-- /.content -->
@stop
@section('css')
<style>
    /* Ensure DataTable search box is visible */
    .dataTables_filter {
        float: right !important;
        text-align: right !important;
        margin-bottom: 10px !important;
    }
    
    .dataTables_filter input {
        margin-left: 5px !important;
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        padding: 5px 10px !important;
        width: 200px !important;
    }
    
    .dataTables_length {
        float: left !important;
        margin-bottom: 10px !important;
    }
    
    .dataTables_length select {
        margin: 0 5px !important;
        border: 1px solid #ddd !important;
        border-radius: 4px !important;
        padding: 3px 5px !important;
    }
    
    /* Export buttons styling */
    .dt-buttons {
        margin-bottom: 10px;
        display: inline-block;
    }
    
    .dt-buttons .btn {
        margin-right: 5px;
        margin-bottom: 5px;
    }
    
    /* Ensure proper spacing */
    .dataTables_wrapper .row {
        margin: 0 !important;
    }
    
    .dataTables_wrapper .col-md-3,
    .dataTables_wrapper .col-md-5,
    .dataTables_wrapper .col-md-4,
    .dataTables_wrapper .col-sm-4,
    .dataTables_wrapper .col-sm-6,
    .dataTables_wrapper .col-xs-12 {
        padding: 0 5px !important;
    }
</style>
@endsection

@section('javascript')
<script type="text/javascript">
    //Roles table
    $(document).ready( function(){
        console.log('Initializing users DataTable...');
        
        // Configure DataTable with export buttons
        var buttons_config = [];
        
        @can('view_export_buttons')
        buttons_config = [
            {
                extend: 'copy',
                text: '<i class="fa fa-copy"></i> Copy',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5] // Exclude action column
                }
            },
            {
                extend: 'csv',
                text: '<i class="fa fa-file-text-o"></i> CSV',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5] // Exclude action column
                }
            },
            {
                extend: 'excel',
                text: '<i class="fa fa-file-excel-o"></i> Excel',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5] // Exclude action column
                }
            },
            {
                extend: 'pdf',
                text: '<i class="fa fa-file-pdf-o"></i> PDF',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5] // Exclude action column
                }
            },
            {
                extend: 'print',
                text: '<i class="fa fa-print"></i> Print',
                exportOptions: {
                    columns: [0, 1, 2, 3, 4, 5] // Exclude action column
                }
            }
        ];
        @endcan

        var dom_setting = '';
        if (buttons_config.length > 0) {
            dom_setting = '<"row margin-bottom-10"<"col-md-3 col-sm-4 col-xs-12"l><"col-md-5 col-sm-4 col-xs-12 text-center"B><"col-md-4 col-sm-4 col-xs-12 text-right"fr>>t<"row margin-top-10"<"col-sm-6 col-xs-12"i><"col-sm-6 col-xs-12 text-right"p>>';
        } else {
            dom_setting = '<"row margin-bottom-10"<"col-sm-6 col-xs-12"l><"col-sm-6 col-xs-12 text-right"fr>>t<"row margin-top-10"<"col-sm-6 col-xs-12"i><"col-sm-6 col-xs-12 text-right"p>>';
        }

        var users_table = $('#users_table').DataTable({
                    processing: true,
                    serverSide: true,
                    ajax: {
                        url: "{{ action([\App\Http\Controllers\ManageUserController::class, 'index']) }}",
                        data: function(d) {
                            if ($('#user_status_filter').length > 0) {
                                d.status = $('#user_status_filter').val();
                            } else {
                                var urlParams = new URLSearchParams(window.location.search);
                                if (urlParams.get('status')) {
                                    d.status = urlParams.get('status');
                                }
                            }

                            if ($('#user_department_filter').length > 0) {
                                d.department_id = $('#user_department_filter').val();
                            }
                        }
                    },
                    columnDefs: [ {
                        "targets": [6], // Action column
                        "orderable": false,
                        "searchable": false
                    } ],
                    "columns":[
                        {"data":"username", "name": "username"},
                        {"data":"full_name", "name": "full_name"},
                        {"data":"role", "name": "role", "orderable": false, "searchable": false},
                        {"data":"email", "name": "email"},
                        {"data":"designation", "name": "designation"},
                        {"data":"contact_number", "name": "contact_number"},
                        {"data":"action", "name": "action", "orderable": false, "searchable": false}
                    ],
                    buttons: buttons_config,
                    "lengthMenu": [
                        [10, 50, 100, 500, 1000, -1],
                        [10, 50, 100, 500, 1000, "{{ __('lang_v1.all') }}"]
                    ],
                    "pageLength": 50,
                    "language": {
                        "search": "Search:",
                        "searchPlaceholder": "Type to search users..."
                    },
                    "dom": dom_setting,
                    "order": [[1, 'asc']], // Sort by name by default
                    "responsive": true,
                    "autoWidth": false
                });

        $(document).on('change', '#user_status_filter, #user_department_filter', function() {
            users_table.ajax.reload();
        });
                
        // Debug: Check if search box is created
        setTimeout(function() {
            var searchBox = $('.dataTables_filter input');
            console.log('Search box found:', searchBox.length);
            if (searchBox.length > 0) {
                console.log('Search box is visible:', searchBox.is(':visible'));
                console.log('Search box value:', searchBox.val());
            } else {
                console.log('Search box not found!');
            }
        }, 1000);
        $(document).on('click', 'button.delete_user_button', function(){
            swal({
              title: LANG.sure,
              text: LANG.confirm_delete_user,
              icon: "warning",
              buttons: true,
              dangerMode: true,
            }).then((willDelete) => {
                if (willDelete) {
                    var href = $(this).data('href');
                    var data = $(this).serialize();
                    $.ajax({
                        method: "DELETE",
                        url: href,
                        dataType: "json",
                        data: data,
                        success: function(result){
                            if(result.success == true){
                                toastr.success(result.msg);
                                users_table.ajax.reload();
                            } else {
                                toastr.error(result.msg);
                            }
                        }
                    });
                }
             });
        });
        
    });
    
    
</script>
@endsection
