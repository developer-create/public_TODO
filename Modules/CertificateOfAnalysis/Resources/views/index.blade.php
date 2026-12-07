@extends('layouts.app')

@section('title', __('certificate_of_analysis::lang.module_name'))

@section('content')

<section class="content-header">
    <h1>@lang('certificate_of_analysis::lang.module_name')</h1>
</section>

<section class="content">
    @php
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        $can_create = auth()->user()->can('superadmin') || in_array('certificate_of_analysis.create', $direct_permissions, true);
        $can_edit_all = auth()->user()->can('superadmin') || in_array('certificate_of_analysis.edit_all', $direct_permissions, true);
        $can_edit_own = auth()->user()->can('superadmin') || in_array('certificate_of_analysis.edit_own', $direct_permissions, true);
        $can_delete_all = auth()->user()->can('superadmin') || in_array('certificate_of_analysis.delete_all', $direct_permissions, true);
        $can_delete_own = auth()->user()->can('superadmin') || in_array('certificate_of_analysis.delete_own', $direct_permissions, true);
    @endphp
    @if (session('status'))
        <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert">&times;</button>
            @if(is_array(session('status')))
                {{ session('status')['msg'] ?? '' }}
            @else
                {{ session('status') }}
            @endif
        </div>
    @endif

    <div class="box box-primary">
        <div class="box-header with-border">
            @if($can_create)
                <a href="{{ route('certificate_of_analysis.create') }}" class="btn btn-primary pull-right">
                    <i class="fa fa-plus"></i> @lang('certificate_of_analysis::lang.add')
                </a>
            @endif
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('certificate_of_analysis::lang.product_name')</th>
                            <th>@lang('certificate_of_analysis::lang.batch_no')</th>
                            <th>@lang('certificate_of_analysis::lang.report_no')</th>
                            <th>@lang('certificate_of_analysis::lang.report_date')</th>
                            <th>@lang('messages.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $row)
                            <tr>
                                <td>{{ $row->product_name }}</td>
                                <td>{{ $row->batch_no }}</td>
                                <td>{{ $row->report_no }}</td>
                                <td>@if($row->report_date) @format_date($row->report_date) @endif</td>
                                <td>
                                    <a href="{{ route('certificate_of_analysis.show', $row->id) }}" class="btn btn-xs btn-info">@lang('messages.view')</a>
                                    @if($can_edit_all || ($can_edit_own && (int) $row->created_by === (int) auth()->id()))
                                        <a href="{{ route('certificate_of_analysis.edit', $row->id) }}" class="btn btn-xs btn-primary">@lang('messages.edit')</a>
                                    @endif
                                    <a href="{{ route('certificate_of_analysis.print', $row->id) }}" class="btn btn-xs btn-default" target="_blank">@lang('certificate_of_analysis::lang.print')</a>
                                    @if($can_delete_all || ($can_delete_own && (int) $row->created_by === (int) auth()->id()))
                                        {!! Form::open(['url' => route('certificate_of_analysis.destroy', $row->id), 'method' => 'delete', 'style' => 'display:inline', 'onsubmit' => "return confirm('Are you sure?')"]) !!}
                                            <button type="submit" class="btn btn-xs btn-danger">@lang('messages.delete')</button>
                                        {!! Form::close() !!}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">@lang('lang_v1.no_data')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $items->links() }}
        </div>
    </div>
</section>

@endsection
