@extends('layouts.app')

@section('title', __('crm::lang.lead'))

@section('css')
<style>
    #leads_table th, #leads_table td {
        white-space: nowrap !important;
    }
    #leads_table {
        min-width: 2000px !important;
    }
    .dataTables_scrollBody {
        overflow-x: auto !important;
    }
    /* Action dropdown: proper positioning and visibility control */
    #leads_table .btn-group {
        position: relative;
    }
    #leads_table .btn-group.open {
        position: relative;
        z-index: 10200;
    }
    /* Dropdown menu: hidden by default - Bootstrap's .open class will show it */
    #leads_table .dropdown-menu {
        display: none !important; /* Force hidden by default */
        position: absolute;
        top: 100%;
        left: 0;
        z-index: 10201;
        min-width: 160px;
        padding: 5px 0;
        margin: 2px 0 0;
        list-style: none;
        background-color: #fff;
        border: 1px solid rgba(0,0,0,.15);
        border-radius: 4px;
        box-shadow: 0 6px 12px rgba(0,0,0,.175);
        overflow: visible; /* Allow dropdown to extend if needed */
    }
    /* Show dropdown when btn-group has .open class - override default hidden */
    #leads_table .btn-group.open .dropdown-menu {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    /* When inside scrollable DataTable body */
    .dataTables_scrollBody #leads_table .dropdown-menu {
        position: absolute;
        z-index: 10201;
        display: none !important; /* Hidden by default */
    }
    .dataTables_scrollBody #leads_table .btn-group.open .dropdown-menu {
        display: block !important;
        visibility: visible !important;
        opacity: 1 !important;
    }
    /* When dropdown is moved to body by JS (for proper positioning) */
    body > .leads-action-dropdown {
        display: block !important;
        position: fixed !important;
        z-index: 10201 !important;
        visibility: visible !important;
        opacity: 1 !important;
        min-width: 160px;
        padding: 5px 0;
        margin: 0;
        list-style: none;
        background-color: #fff;
        border: 1px solid rgba(0,0,0,.15);
        border-radius: 4px;
        box-shadow: 0 6px 12px rgba(0,0,0,.175);
    }
    /* Ensure dropdown menu items are properly styled */
    #leads_table .dropdown-menu li {
        display: block;
    }
    #leads_table .dropdown-menu li a {
        display: block;
        padding: 3px 20px;
        clear: both;
        font-weight: normal;
        line-height: 1.42857143;
        color: #333;
        white-space: nowrap;
        cursor: pointer;
    }
    #leads_table .dropdown-menu li a:hover {
        color: #262626;
        background-color: #f5f5f5;
    }
    /* Prevent dropdown from breaking table layout */
    #leads_table td {
        overflow: visible;
        position: relative;
    }
</style>
@endsection

@section('content')
@include('crm::layouts.nav')
<!-- Content Header (Page header) -->
<section class="content-header no-print">
   <h1>@lang('crm::lang.leads')</h1>
</section>

<section class="content no-print">
    @component('components.filters', ['title' => __('report.filters')])
        <div class="row">
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('source', __('crm::lang.source') . ':') !!}
                    {!! Form::select('source', $sources, null, ['class' => 'form-control select2', 'id' => 'source', 'placeholder' => __('messages.all')]); !!}
                </div>    
            </div>
            <div class="col-md-4">
                <div class="form-group">
                     {!! Form::label('life_stage', __('crm::lang.life_stage') . ':') !!}
                    {!! Form::select('life_stage', $life_stages, null, ['class' => 'form-control select2', 'id' => 'life_stage', 'placeholder' => __('messages.all')]); !!}
                </div>
            </div>
            @if(count($users) > 0)
            <div class="col-md-4">
                <div class="form-group">
                    {!! Form::label('user_id', __('lang_v1.assigned_to') . ':') !!}
                    {!! Form::select('user_id', $users, null, ['class' => 'form-control select2', 'id' => 'user_id', 'placeholder' => __('messages.all')]); !!}
                </div>    
            </div>
            @endif
        </div>
    @endcomponent
	@component('components.widget', ['class' => 'box-primary', 'title' => __('crm::lang.all_leads')])
        @slot('tool')
            <div class="box-tools">
                <button type="button" class="btn btn-sm btn-primary btn-add-lead pull-right m-5" data-href="{{url('crm/leads/create')}}">
                    <i class="fa fa-plus"></i> @lang('messages.add')
                </button>
            </div>
        @endslot
        <table class="table table-bordered table-striped" id="leads_table" style="width: 100%;">
		        <thead>
		            <tr>
		                <th> @lang('messages.action')</th>
		                <th>@lang('lang_v1.contact_id')</th>
		                <th>@lang('contact.name')</th>
                        <th>@lang('contact.mobile')</th>
                        <th>@lang('business.email')</th>
                        <th>@lang('crm::lang.source')</th>
                        <th style="width: 200px !important">
                            @lang('crm::lang.last_follow_up')
                        </th>
                        <th style="width: 200px !important">
                            @lang('crm::lang.upcoming_follow_up')
                        </th>
                        <th>@lang('crm::lang.life_stage')</th>
                        <th>@lang('lang_v1.assigned_to')</th>
                        <th>@lang('business.address')</th>
                        <th>@lang('contact.tax_no')</th>
                        <th>@lang('lang_v1.added_on')</th>
                        @php
                            $custom_labels = json_decode(session('business.custom_labels'), true);
                        @endphp
                        <th>
                            {{ $custom_labels['contact']['custom_field_1'] ?? __('lang_v1.contact_custom_field1') }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_2'] ?? __('lang_v1.contact_custom_field2') }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_3'] ?? __('lang_v1.contact_custom_field3') }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_4'] ?? __('lang_v1.contact_custom_field4') }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_5'] ?? __('lang_v1.custom_field', ['number' => 5]) }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_6'] ?? __('lang_v1.custom_field', ['number' => 6]) }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_7'] ?? __('lang_v1.custom_field', ['number' => 7]) }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_8'] ?? __('lang_v1.custom_field', ['number' => 8]) }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_9'] ?? __('lang_v1.custom_field', ['number' => 9]) }}
                        </th>
                        <th>
                            {{ $custom_labels['contact']['custom_field_10'] ?? __('lang_v1.custom_field', ['number' => 10]) }}
                        </th>
		            </tr>
		        </thead>
                <tfoot>
                    <tr class="bg-gray font-17 text-center footer-total">
                        <td colspan="23" class="text-left">
                            <button type="button" class="btn btn-xs btn-success update_contact_location" data-type="add">@lang('lang_v1.add_to_location')</button>
                                &nbsp;
                                <button type="button" class="btn btn-xs bg-navy update_contact_location" data-type="remove">@lang('lang_v1.remove_from_location')</button>
                        </td>
                    </tr>
                </tfoot>
		    </table>
    @endcomponent
    <div class="modal contact_modal" tabindex="-1" role="dialog" 
    	aria-labelledby="gridSystemModalLabel">
    </div>
    <div class="modal fade schedule" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel">
    </div>
</section>
@endsection
@section('javascript')
	<script src="{{ asset('modules/crm/js/crm.js?v=' . $asset_v) }}"></script>
    <script type="text/javascript">
        $(document).ready(function() {
            function getQueryParam(name) {
                var results = new RegExp('[\?&]' + name + '=([^&#]*)').exec(window.location.href);
                return results ? results[1] : null;
            }

            // Force initialization of leads_table
            if ($('#leads_table').length > 0) {
                if ($.fn.DataTable.isDataTable('#leads_table')) {
                    $('#leads_table').DataTable().destroy();
                }
                
                leads_datatable = $("#leads_table").DataTable({
                    processing: true,
                    serverSide: true,
                    scrollY: "75vh",
                    scrollX: true,
                    scrollCollapse: true,
                    autoWidth: false,
                    ajax: {
                        url: location.href,
                        data: function(d) {
                            d.source = $("#source").val();
                            d.life_stage = $("#life_stage").val();
                            d.user_id = $("#user_id").val();
                            d.lead_view = 'list_view';
                        }
                    },
                    columnDefs: [
                        {
                            targets: [0, 5, 8, 9],
                            orderable: false,
                            searchable: false,
                        },
                    ],
                    aaSorting: [[6, 'desc']],
                    columns: [
                        { data: 'action', name: 'action' },
                        { data: 'contact_id', name: 'contact_id' },
                        { data: 'name', name: 'name' },
                        { data: 'mobile', name: 'mobile' },
                        { data: 'email', name: 'email' },
                        { data: 'crm_source', name: 'crm_source' },
                        { data: 'last_follow_up', name: 'last_follow_up', searchable: false},
                        { data: 'upcoming_follow_up', name: 'upcoming_follow_up', searchable: false},
                        { data: 'crm_life_stage', name: 'crm_life_stage' },
                        { data: 'leadUsers', name: 'leadUsers' },
                        { data: 'address', name: 'address', orderable: false },
                        { data: 'tax_number', name: 'tax_number' },
                        { data: 'created_at', name: 'created_at' },
                        { data: 'custom_field1', name: 'custom_field1' },
                        { data: 'custom_field2', name: 'custom_field2' },
                        { data: 'custom_field3', name: 'custom_field3' },
                        { data: 'custom_field4', name: 'custom_field4' },
                        { data: 'custom_field5', name: 'custom_field5' },
                        { data: 'custom_field6', name: 'custom_field6' },
                        { data: 'custom_field7', name: 'custom_field7' },
                        { data: 'custom_field8', name: 'custom_field8' },
                        { data: 'custom_field9', name: 'custom_field9' },
                        { data: 'custom_field10', name: 'custom_field10' }
                    ]
                });

                // Fix for alignment and scroll issues
                setTimeout(function() {
                    leads_datatable.columns.adjust().draw();
                }, 500);
                
                // Initialize Bootstrap dropdowns after DataTable is ready
                setTimeout(function() {
                    // Ensure all dropdowns are hidden by default
                    $('#leads_table .btn-group').removeClass('open');
                    $('#leads_table .dropdown-menu').hide().css('display', 'none');
                    
                    // Initialize Bootstrap dropdown functionality
                    $('#leads_table .btn-group [data-toggle="dropdown"]').each(function() {
                        var $btn = $(this);
                        if (!$btn.data('bs.dropdown')) {
                            $btn.dropdown();
                        }
                    });
                    
                    // Clean up any orphaned dropdowns from body
                    $('body > .leads-action-dropdown').remove();
                }, 600);
            }

            /* Action dropdown: move to body when shown to avoid clipping by DataTables scroll */
            function putLeadsDropdownBack() {
                var $menu = $('body > .leads-action-dropdown');
                if ($menu.length) {
                    var $group = $menu.data('dropdown-group');
                    
                    // Remove scroll/resize handlers
                    var handlerId = $menu.data('handler-id');
                    if (handlerId) {
                        $(window).off('scroll.' + handlerId);
                        $(window).off('resize.' + handlerId);
                        $menu.removeData('handler-id');
                    }
                    
                    if ($group && $group.length) {
                        $menu.removeClass('leads-action-dropdown')
                            .removeData('dropdown-group')
                            .css({ 
                                position: '', 
                                top: '', 
                                left: '', 
                                minWidth: '', 
                                maxWidth: '',
                                zIndex: '', 
                                display: '',
                                margin: '',
                                visibility: '',
                                opacity: '',
                                padding: ''
                            })
                            .detach()
                            .appendTo($group);
                        // Ensure it's hidden after moving back
                        $group.removeClass('open');
                        $menu.hide().css('display', 'none');
                    } else {
                        // Orphaned dropdown - just remove it
                        $menu.remove();
                    }
                }
            }
            
            // Move dropdown to body when it's shown (after Bootstrap shows it)
            $(document).on('shown.bs.dropdown', '#leads_table .btn-group', function(e) {
                var $group = $(this);
                var $menu = $group.find('.dropdown-menu');
                var $toggle = $group.find('[data-toggle="dropdown"]');
                
                // Only move if dropdown exists and button exists
                if (!$menu.length || !$toggle.length) {
                    return;
                }
                
                // Check if menu is already moved to body
                if ($menu.hasClass('leads-action-dropdown') && $menu.closest('body').length && !$menu.closest('#leads_table').length) {
                    // Already moved, just update position
                    var toggleRect = $toggle[0].getBoundingClientRect();
                    $menu.css({
                        top: toggleRect.bottom + 'px',
                        left: toggleRect.left + 'px'
                    });
                    return;
                }
                
                // Small delay to let Bootstrap finish positioning
                setTimeout(function() {
                    // Re-check elements (they might have changed)
                    if (!$menu.length || !$toggle.length || !$group.length) {
                        return;
                    }
                    
                    // Get button position relative to viewport (must be before detach)
                    var toggleRect = $toggle[0].getBoundingClientRect();
                    
                    // Always move for DataTables to avoid clipping issues
                    // Move dropdown to body and position it using fixed positioning
                    $menu.addClass('leads-action-dropdown')
                        .data('dropdown-group', $group)
                        .detach() // Remove from DOM
                        .appendTo('body')
                        .css({ 
                            position: 'fixed', // Fixed positioning relative to viewport
                            top: toggleRect.bottom + 'px', // Position directly below button
                            left: toggleRect.left + 'px', // Align with left edge of button
                            minWidth: Math.max(toggleRect.width, 160) + 'px',
                            maxWidth: 'none',
                            display: 'block',
                            visibility: 'visible',
                            opacity: '1',
                            zIndex: '10201',
                            margin: '0',
                            padding: '5px 0'
                        });
                    
                    // Update position on scroll/resize to keep it aligned with button
                    var handlerId = 'leads-dropdown-' + Date.now() + '-' + Math.random();
                    var updatePosition = function() {
                        if ($menu.hasClass('leads-action-dropdown') && $menu.closest('body').length && $toggle.length && $toggle.is(':visible')) {
                            try {
                                var newRect = $toggle[0].getBoundingClientRect();
                                $menu.css({
                                    top: newRect.bottom + 'px',
                                    left: newRect.left + 'px'
                                });
                            } catch(e) {
                                // Element might be removed, cleanup
                                $(window).off('scroll.' + handlerId);
                                $(window).off('resize.' + handlerId);
                            }
                        }
                    };
                    
                    // Attach scroll/resize handlers with unique ID
                    $(window).off('scroll.' + handlerId).on('scroll.' + handlerId, updatePosition);
                    $(window).off('resize.' + handlerId).on('resize.' + handlerId, updatePosition);
                    
                    // Store handler ID for cleanup
                    $menu.data('handler-id', handlerId);
                }, 50); // Small delay to ensure Bootstrap has positioned it
            });
            
            // Move dropdown back when hidden
            $(document).on('hide.bs.dropdown', '#leads_table .btn-group', function() {
                putLeadsDropdownBack();
            });
            
            // Also handle hidden event to ensure cleanup
            $(document).on('hidden.bs.dropdown', '#leads_table .btn-group', function() {
                putLeadsDropdownBack();
            });
            
            // Close dropdown when clicking outside
            $(document).on('click', 'body', function(e) {
                var $target = $(e.target);
                // Check if click is outside both button group and dropdown menu
                if (!$target.closest('#leads_table .btn-group').length && 
                    !$target.closest('body > .leads-action-dropdown').length) {
                    $('#leads_table .btn-group').removeClass('open');
                    putLeadsDropdownBack();
                }
            });
            
            // Also handle clicks on dropdown items
            $(document).on('click', 'body > .leads-action-dropdown a', function(e) {
                // Let the click event propagate normally, then close dropdown
                setTimeout(function() {
                    $('#leads_table .btn-group').removeClass('open');
                    putLeadsDropdownBack();
                }, 100);
            });
            
            // Ensure Bootstrap dropdown is initialized for dynamically loaded content
            $(document).on('draw.dt', '#leads_table', function() {
                // Clean up any orphaned dropdowns first
                putLeadsDropdownBack();
                
                // Ensure all dropdowns are hidden by default
                $('#leads_table .btn-group').removeClass('open');
                $('#leads_table .dropdown-menu').hide();
                
                // Re-initialize dropdowns after DataTable redraw
                setTimeout(function() {
                    $('#leads_table .btn-group [data-toggle="dropdown"]').each(function() {
                        var $btn = $(this);
                        if (!$btn.data('bs.dropdown')) {
                            $btn.dropdown();
                        }
                    });
                }, 100);
            });

            $(document).on('change', '#source, #life_stage, #user_id', function() {
                leads_datatable.ajax.reload();
            });

            $(document).on('click', '.btn-add-lead', function(e) {
                e.preventDefault();
                var url = $(this).attr('data-href');
                if (!url) {
                    url = $(this).data('href');
                }
                $.ajax({
                    method: 'GET',
                    url: url,
                    dataType: 'html',
                    success: function(result) {
                        if ($('.contact_modal').length == 0) {
                            $('body').append('<div class="modal fade contact_modal" tabindex="-1" role="dialog"></div>');
                        }
                        $('.contact_modal').html(result).modal('show');
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                    }
                });
            });

            $(document).on('click', '.view_lead', function(e) {
                e.preventDefault();
                var url = $(this).attr('href');
                $.ajax({
                    method: 'GET',
                    url: url,
                    dataType: 'html',
                    success: function(result) {
                        $('.contact_modal').html(result).modal('show');
                    }
                });
            });

            $(document).on('click', '.edit_lead', function(e) {
                e.preventDefault();
                var url = $(this).attr('data-href');
                if (!url) {
                    url = $(this).data('href');
                }
                $.ajax({
                    method: 'GET',
                    url: url,
                    dataType: 'html',
                    success: function(result) {
                        if ($('.contact_modal').length == 0) {
                            $('body').append('<div class="modal fade contact_modal" tabindex="-1" role="dialog"></div>');
                        }
                        $('.contact_modal').html(result).modal('show');
                    },
                    error: function(xhr) {
                        console.log(xhr.responseText);
                    }
                });
            });

            $(document).on('click', '.delete_a_lead', function(e) {
                e.preventDefault();
                var url = $(this).data('href');
                swal({
                    title: LANG.sure,
                    icon: "warning",
                    buttons: true,
                    dangerMode: true,
                }).then((willDelete) => {
                    if (willDelete) {
                        $.ajax({
                            method: 'DELETE',
                            url: url,
                            dataType: 'json',
                            success: function(result) {
                                if (result.success == true) {
                                    toastr.success(result.msg);
                                    leads_datatable.ajax.reload();
                                } else {
                                    toastr.error(result.msg);
                                }
                            }
                        });
                    }
                });
            });

            $(document).on('click', '.convert_to_customer', function(e) {
                e.preventDefault();
                var url = $(this).data('href');
                $.ajax({
                    method: 'GET',
                    url: url,
                    dataType: 'html',
                    success: function(result) {
                        $('.contact_modal').html(result).modal('show');
                    }
                });
            });

            // Follow-up modal initialization
            $(document).on('shown.bs.modal', '.schedule, .edit_schedule, .schedule_log_modal, .contact_modal', function (event) {
                var modal = $(this);
                // console.log('Modal shown: ' + modal.attr('class'));
                
                // Initialize form validation if jQuery Validate is available
                // Note: app.js handles contact form validation initialization
                // We just ensure the form is ready for validation

                if (typeof $.fn.datetimepicker === 'function') {
                    modal.find('.datetimepicker').datetimepicker({
                        ignoreReadonly: true,
                        format: (typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + ' ' + (typeof moment_time_format !== 'undefined' ? moment_time_format : 'HH:mm')
                    });
                }

                if (typeof $.fn.select2 === 'function') {
                    modal.find(".select2").select2({
                        dropdownParent: modal
                    });
                }

                if (typeof $.fn.iCheck === 'function') {
                    modal.find('input[type="checkbox"].input-icheck').iCheck({
                        checkboxClass: 'icheckbox_square-blue',
                    });
                }

                if (modal.hasClass('contact_modal')) {
                    // console.log('Contact modal initialized');
                    
                    // Initialize radio button handlers for individual/business
                    modal.find('input[type=radio][name="contact_type_radio"]').off('change').on('change', function() {
                        if (this.value == 'individual') {
                            modal.find('div.individual').show();
                            modal.find('div.business').hide();
                        } else if (this.value == 'business') {
                            modal.find('div.individual').hide();
                            modal.find('div.business').show();
                        }
                    });
                    
                    // Initialize export checkbox handler
                    if (modal.find('#is_customer_export').is(':checked')) {
                        modal.find('div.export_div').show();
                    }
                    modal.find('#is_customer_export').off('change').on('change', function() {
                        if ($(this).is(':checked')) {
                            modal.find('div.export_div').show();
                        } else {
                            modal.find('div.export_div').hide();
                        }
                    });
                    
                    // Initialize "Add more information" button handler
                    modal.find('.more_btn').off('click').on('click', function() {
                        var target = $(this).data('target');
                        if (target) {
                            modal.find(target).toggleClass('hide');
                            // Fix required fields after toggle
                            setTimeout(function() {
                                var $form = modal.find('form#contact_add_form, form#contact_edit_form');
                                if ($form.length) {
                                    if (typeof window.fixHiddenRequiredFields === 'function') {
                                        window.fixHiddenRequiredFields($form);
                                    }
                                }
                            }, 50);
                        }
                    });
                    
                    // Initialize contact person button handler (if exists)
                    modal.find('.more_btn[data-target="#contact_person_div"]').off('click').on('click', function() {
                        var target = $(this).data('target');
                        if (target) {
                            modal.find(target).toggleClass('hide');
                            // Fix required fields after toggle
                            setTimeout(function() {
                                var $form = modal.find('form#contact_add_form, form#contact_edit_form');
                                if ($form.length) {
                                    if (typeof window.fixHiddenRequiredFields === 'function') {
                                        window.fixHiddenRequiredFields($form);
                                    }
                                }
                            }, 50);
                        }
                    });
                    
                    // Fix hidden required fields on modal show
                    setTimeout(function() {
                        var $form = modal.find('form#contact_add_form, form#contact_edit_form');
                        if ($form.length && typeof window.fixHiddenRequiredFields === 'function') {
                            window.fixHiddenRequiredFields($form);
                        }
                    }, 100);
                    
                    // Initialize lead additional fields visibility
                    modal.find('div.lead_additional_div').hide();
                    
                    // Force show lead additional fields if type is lead
                    if (modal.find('#contact_type').val() == 'lead') {
                        modal.find('div.supplier_fields').hide();
                        modal.find('div.customer_fields').hide();
                        modal.find('div.opening_balance').hide();
                        modal.find('div.pay_term').hide();
                        modal.find('.lead_additional_div').removeClass('hide').show();
                        modal.find('div.shipping_addr_div').hide();
                    }

                    // Initialize contact type change handler
                    modal.find('#contact_type').off('change').on('change', function() {
                        var t = $(this).val();
                        if (t == 'customer') {
                            modal.find('div.supplier_fields').hide();
                            modal.find('div.customer_fields').show();
                            modal.find('div.lead_additional_div').hide();
                        } else if (t == 'supplier') {
                            modal.find('div.supplier_fields').show();
                            modal.find('div.customer_fields').hide();
                            modal.find('div.lead_additional_div').hide();
                        } else if (t == 'both') {
                            modal.find('div.supplier_fields').show();
                            modal.find('div.customer_fields').show();
                            modal.find('div.lead_additional_div').hide();
                        } else if (t == 'lead') {
                            modal.find('div.customer_fields').hide();
                            modal.find('div.supplier_fields').hide();
                            modal.find('div.opening_balance').hide();
                            modal.find('div.pay_term').hide();
                            modal.find('.lead_additional_div').removeClass('hide').show();
                            modal.find('div.shipping_addr_div').hide();
                        }
                    });
                }

                // Initialize toggle for notification
                if (modal.find('#allow_notification').prop('checked')) {
                    modal.find('.allow_notification_elements').removeClass('hide');
                } else {
                    modal.find('.allow_notification_elements').addClass('hide');
                }

                modal.find('#allow_notification').on('ifChecked', function() {
                    modal.find('.allow_notification_elements').removeClass('hide');
                });
                modal.find('#allow_notification').on('ifUnchecked', function() {
                    modal.find('.allow_notification_elements').addClass('hide');
                });
            });

            // Handle follow-up form submission
            $(document).on('submit', 'form#add_schedule, form#edit_schedule', function(e){
                e.preventDefault();
                var form = $(this);
                var data = form.serialize();
                $.ajax({
                    method: "POST",
                    url: form.attr("action"),
                    dataType: "json",
                    data: data,
                    success: function(result){
                        if(result.success == true){
                            $('.schedule, .edit_schedule').modal("hide");
                            toastr.success(result.msg);
                            if (typeof leads_datatable !== 'undefined') {
                                leads_datatable.ajax.reload();
                            }
                        } else {
                            toastr.error(result.msg);
                        }
                    }
                });
            });

            // Fix for hidden required fields - remove required attribute from hidden fields
            // This prevents HTML5 validation errors for fields inside hidden containers
            window.fixHiddenRequiredFields = function($form) {
                // Find all required fields inside hidden containers
                $form.find('input[required], select[required], textarea[required]').each(function() {
                    var $field = $(this);
                    var $container = $field.closest('.hide, [style*="display: none"], [style*="display:none"]');
                    
                    // Check if field is inside a hidden container
                    if ($container.length > 0 || $field.is(':hidden') || $field.closest(':hidden').length > 0) {
                        // Remove required attribute and store it for restoration
                        if (!$field.data('was-required')) {
                            $field.data('was-required', true);
                            $field.removeAttr('required');
                        }
                    } else {
                        // Field is visible, restore required if it was removed
                        if ($field.data('was-required')) {
                            $field.attr('required', 'required');
                            $field.removeData('was-required');
                        }
                    }
                });
            }
            
            // Handle contact form submission - let app.js validation handle it first
            // Only use this as fallback if validation is not working
            $(document).on('submit', 'form#contact_add_form, form#contact_edit_form', function(e){
                var form = $(this);
                var $form = $(form);
                
                // Fix hidden required fields before validation/submission
                if (typeof window.fixHiddenRequiredFields === 'function') {
                    window.fixHiddenRequiredFields($form);
                }
                
                // Check if jQuery Validate is available and form is validated
                if (typeof $.fn.validate === 'function') {
                    // Check if form has validation initialized
                    if ($form.data('validator') || $form.validate) {
                        // Let validation handle it - don't prevent default here
                        // The submitHandler in app.js will handle AJAX submission
                        return;
                    }
                }
                
                // Fallback: handle submission directly if validation not initialized
                e.preventDefault();
                var data = $form.serialize();
                $.ajax({
                    method: "POST",
                    url: $form.attr("action"),
                    dataType: "json",
                    data: data,
                    success: function(result){
                        if(result.success == true){
                            $('.contact_modal').modal("hide");
                            toastr.success(result.msg);
                            if (typeof leads_datatable !== 'undefined') {
                                leads_datatable.ajax.reload();
                            }
                        } else {
                            toastr.error(result.msg || 'Failed to save');
                        }
                    },
                    error: function(xhr) {
                        var err = xhr.responseJSON;
                        if (err && err.msg) {
                            toastr.error(err.msg);
                        } else if (xhr.responseText) {
                            // Try to parse HTML error response
                            var errorMsg = 'Something went wrong';
                            try {
                                var parser = new DOMParser();
                                var doc = parser.parseFromString(xhr.responseText, 'text/html');
                                var errorElement = doc.querySelector('.error, .alert-danger, [class*="error"]');
                                if (errorElement) {
                                    errorMsg = errorElement.textContent.trim();
                                }
                            } catch(parseError) {
                                console.error('Error parsing response:', parseError);
                            }
                            toastr.error(errorMsg);
                        } else {
                            toastr.error('Something went wrong');
                        }
                    }
                });
            });
            
            // Also fix hidden fields when contact person sections are toggled
            $(document).on('click', '.contact_modal .more_btn', function() {
                var $modal = $(this).closest('.contact_modal');
                setTimeout(function() {
                    if ($modal.length && typeof window.fixHiddenRequiredFields === 'function') {
                        var $form = $modal.find('form#contact_add_form, form#contact_edit_form');
                        if ($form.length) {
                            window.fixHiddenRequiredFields($form);
                        }
                    }
                }, 100);
            });
        });
    </script>
@endsection