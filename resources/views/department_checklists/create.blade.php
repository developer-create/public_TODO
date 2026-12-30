@extends('layouts.app')
@section('title', __('Add Checklist Item'))

@section('content')
<section class="content-header">
    <h1>
        <i class="fa fa-plus-circle text-primary"></i> @lang('Add Department Checklist Item')
        <small>HR / Admin / Operations</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">Checklist Details</h3>
            <div class="box-tools">
                <a href="{{ route('checklists.index', ['period' => $defaultPeriod]) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to Checklists
                </a>
            </div>
        </div>
        <form action="{{ route('checklists.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="box-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul style="margin-bottom:0;">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @include('department_checklists.partials.form')
            </div>
            <div class="box-footer text-right">
                <a href="{{ route('checklists.index', ['period' => $defaultPeriod]) }}" class="btn btn-default">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Save Checklist Item
                </button>
            </div>
        </form>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function() {
    $('.select2').select2({ width: '100%' });
});
</script>
@endsection
