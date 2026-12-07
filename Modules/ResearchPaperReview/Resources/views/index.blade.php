@extends('layouts.app')

@section('title', __('research_paper_review::lang.module_name'))

@section('content')

<section class="content-header">
    <h1>@lang('research_paper_review::lang.module_name')
        <small>@lang('research_paper_review::lang.list')</small>
    </h1>
</section>

<section class="content">
    @php
        $direct_permissions = auth()->user()->getDirectPermissions()->pluck('name')->all();
        $can_create = auth()->user()->can('superadmin') || in_array('research_paper_review.create', $direct_permissions, true);
        $can_edit_all = auth()->user()->can('superadmin') || in_array('research_paper_review.edit_all', $direct_permissions, true);
        $can_edit_own = auth()->user()->can('superadmin') || in_array('research_paper_review.edit_own', $direct_permissions, true);
        $can_delete_all = auth()->user()->can('superadmin') || in_array('research_paper_review.delete_all', $direct_permissions, true);
        $can_delete_own = auth()->user()->can('superadmin') || in_array('research_paper_review.delete_own', $direct_permissions, true);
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
                <a href="{{ route('research_paper_review.create') }}" class="btn btn-primary pull-right">
                    <i class="fa fa-plus"></i> @lang('research_paper_review::lang.add')
                </a>
            @endif
        </div>
        <div class="box-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>@lang('research_paper_review::lang.paper_title')</th>
                            <th>@lang('research_paper_review::lang.authors')</th>
                            <th>@lang('research_paper_review::lang.year')</th>
                            <th>@lang('research_paper_review::lang.reviewer_name')</th>
                            <th>@lang('research_paper_review::lang.review_date')</th>
                            <th>@lang('messages.action')</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($reviews as $row)
                            <tr>
                                <td>{{ $row->paper_title }}</td>
                                <td>{{ $row->authors }}</td>
                                <td>{{ $row->year }}</td>
                                <td>{{ $row->reviewer_name }}</td>
                                <td>@if($row->review_date) @format_date($row->review_date) @endif</td>
                                <td>
                                    <a href="{{ route('research_paper_review.show', $row->id) }}" class="btn btn-xs btn-info">@lang('research_paper_review::lang.view')</a>
                                    @if($can_edit_all || ($can_edit_own && (int) $row->created_by === (int) auth()->id()))
                                        <a href="{{ route('research_paper_review.edit', $row->id) }}" class="btn btn-xs btn-primary">@lang('research_paper_review::lang.edit')</a>
                                    @endif
                                    @if($can_delete_all || ($can_delete_own && (int) $row->created_by === (int) auth()->id()))
                                        {!! Form::open(['url' => route('research_paper_review.destroy', $row->id), 'method' => 'delete', 'style' => 'display:inline', 'onsubmit' => "return confirm('Are you sure?')"]) !!}
                                            <button type="submit" class="btn btn-xs btn-danger">@lang('messages.delete')</button>
                                        {!! Form::close() !!}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted">@lang('lang_v1.no_data')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $reviews->links() }}
        </div>
    </div>
</section>

@endsection
