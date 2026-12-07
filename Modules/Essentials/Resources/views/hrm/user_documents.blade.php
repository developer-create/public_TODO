@extends('layouts.app')

@section('title', 'KRA KPI SOP')

@section('content')
@include('essentials::layouts.nav_hrm')

<section class="content-header">
    <h1>KRA KPI SOP</h1>
</section>

<section class="content">
    <div class="nav-tabs-custom">
        <ul class="nav nav-tabs">
            <li class="active">
                <a href="#employee_docs_tab" data-toggle="tab">
                    <i class="fa fa-users"></i> Employee KRA KPI SOP
                </a>
            </li>
            @if(!empty($can_manage_docs))
                <li>
                    <a href="#designation_docs_tab" data-toggle="tab">
                        <i class="fa fa-sitemap"></i> Assign by Designation
                    </a>
                </li>
            @endif
        </ul>

        <div class="tab-content">
            <div class="tab-pane active" id="employee_docs_tab">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="hrm_docs_table">
                        <thead>
                            <tr>
                                <th>@lang('essentials::lang.employee')</th>
                                <th>@lang('essentials::lang.designation')</th>
                                <th>KPI</th>
                                <th>KRA</th>
                                <th>SOP</th>
                                @if(!empty($can_manage_docs))
                                    <th>@lang('messages.action')</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($users as $user)
                                @php
                                    $full_name = trim(($user->surname ?? '') . ' ' . ($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
                                    $desig_name = !empty($user->essentials_designation_id) && isset($designations[$user->essentials_designation_id])
                                        ? $designations[$user->essentials_designation_id]->name
                                        : null;
                                    $desig_doc = !empty($user->essentials_designation_id) && isset($designation_docs[$user->essentials_designation_id])
                                        ? $designation_docs[$user->essentials_designation_id]
                                        : null;
                                @endphp
                                <tr>
                                    <td>{{ $full_name }}</td>
                                    <td>
                                        @if(!empty($desig_name))
                                            {{ $desig_name }}
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    @foreach(['kpi_file', 'kra_file', 'sop_file'] as $doc_type)
                                        @php
                                            $has_user_doc = !empty($user->{$doc_type});
                                            $has_desig_doc = !$has_user_doc && !empty($desig_doc->{$doc_type});
                                        @endphp
                                        <td>
                                            @if($has_user_doc || $has_desig_doc)
                                                <a class="btn btn-xs btn-info" href="{{ route('hrm.user-docs.view', ['user_id' => $user->id, 'doc_type' => $doc_type]) }}" target="_blank">
                                                    <i class="fa fa-eye"></i> View PDF
                                                </a>
                                                <a class="btn btn-xs btn-primary" href="{{ route('hrm.user-docs.download', ['user_id' => $user->id, 'doc_type' => $doc_type]) }}">
                                                    <i class="fa fa-download"></i> Download
                                                </a>
                                                @if($has_desig_doc)
                                                    <span class="label label-default" title="Assigned via Designation">Designation</span>
                                                @endif
                                            @else
                                                <span class="text-muted">Not uploaded</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    @if(!empty($can_manage_docs))
                                        <td>
                                            <button type="button"
                                                class="btn btn-xs btn-default btn-edit-user-docs"
                                                data-user-id="{{ $user->id }}"
                                                data-user-name="{{ $full_name }}">
                                                <i class="fa fa-upload"></i> Update
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ !empty($can_manage_docs) ? 6 : 5 }}" class="text-center">No users found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if(!empty($can_manage_docs))
                <div class="tab-pane" id="designation_docs_tab">
                    <form action="{{ route('hrm.designation-docs.save') }}" method="POST" enctype="multipart/form-data" class="well well-sm">
                        @csrf
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="designation_id">@lang('essentials::lang.designation'):*</label>
                                    <select name="designation_id" id="designation_id" class="form-control select2" style="width: 100%;" required>
                                        <option value="">@lang('messages.please_select')</option>
                                        @foreach($designations as $desig)
                                            <option value="{{ $desig->id }}">{{ $desig->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="desig_kpi_file">KPI File (PDF):</label>
                                    <input type="file" name="kpi_file" id="desig_kpi_file" class="form-control" accept=".pdf,application/pdf">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="desig_kra_file">KRA File (PDF):</label>
                                    <input type="file" name="kra_file" id="desig_kra_file" class="form-control" accept=".pdf,application/pdf">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="desig_sop_file">SOP File (PDF):</label>
                                    <input type="file" name="sop_file" id="desig_sop_file" class="form-control" accept=".pdf,application/pdf">
                                </div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-save"></i> @lang('messages.save')
                        </button>
                    </form>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" id="designation_docs_table">
                            <thead>
                                <tr>
                                    <th>@lang('essentials::lang.designation')</th>
                                    <th>KPI</th>
                                    <th>KRA</th>
                                    <th>SOP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($designations as $desig)
                                    @php
                                        $ddoc = $designation_docs[$desig->id] ?? null;
                                    @endphp
                                    <tr>
                                        <td>{{ $desig->name }}</td>
                                        @foreach(['kpi_file', 'kra_file', 'sop_file'] as $doc_type)
                                            <td>
                                                @if(!empty($ddoc->{$doc_type}))
                                                    <a class="btn btn-xs btn-info" href="{{ route('hrm.designation-docs.view', ['designation_id' => $desig->id, 'doc_type' => $doc_type]) }}" target="_blank">
                                                        <i class="fa fa-eye"></i> View PDF
                                                    </a>
                                                    <a class="btn btn-xs btn-primary" href="{{ route('hrm.designation-docs.download', ['designation_id' => $desig->id, 'doc_type' => $doc_type]) }}">
                                                        <i class="fa fa-download"></i> Download
                                                    </a>
                                                @else
                                                    <span class="text-muted">Not uploaded</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif
        </div>
    </div>
</section>

@if(!empty($can_manage_docs))
<div class="modal fade" id="user_docs_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <form action="{{ route('hrm.user-docs.save') }}" method="POST" enctype="multipart/form-data" class="modal-content">
            @csrf
            <input type="hidden" name="user_id" id="modal_user_id">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">Update KRA / KPI / SOP — <span id="modal_user_name"></span></h4>
            </div>
            <div class="modal-body">
                <div class="form-group">
                    <label for="modal_kpi_file">KPI File (PDF):</label>
                    <input type="file" name="kpi_file" id="modal_kpi_file" class="form-control" accept=".pdf,application/pdf">
                </div>
                <div class="form-group">
                    <label for="modal_kra_file">KRA File (PDF):</label>
                    <input type="file" name="kra_file" id="modal_kra_file" class="form-control" accept=".pdf,application/pdf">
                </div>
                <div class="form-group">
                    <label for="modal_sop_file">SOP File (PDF):</label>
                    <input type="file" name="sop_file" id="modal_sop_file" class="form-control" accept=".pdf,application/pdf">
                </div>
                <p class="help-block">Leave any field blank to keep the existing file (or designation default).</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">@lang('messages.close')</button>
                <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> @lang('messages.save')</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function() {
        $('#hrm_docs_table').DataTable();
        $('#designation_docs_table').DataTable();

        $(document).on('click', '.btn-edit-user-docs', function() {
            $('#modal_user_id').val($(this).data('user-id'));
            $('#modal_user_name').text($(this).data('user-name'));
            $('#user_docs_modal').modal('show');
        });
    });
</script>
@endsection
