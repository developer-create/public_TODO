@extends('layouts.app')
@section('title', __('Edit Checklist Item'))

@section('content')
<section class="content-header">
    <h1>
        <i class="fa fa-edit text-primary"></i> @lang('Edit Checklist Item')
        <small>{{ $checklist->checklist_code }} &middot; {{ $checklist->department }}</small>
    </h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-header with-border">
            <h3 class="box-title">{{ $checklist->title }}</h3>
            <div class="box-tools">
                <a href="{{ route('checklists.show', $checklist->id) }}" class="btn btn-info btn-sm">
                    <i class="fa fa-eye"></i> View Detail
                </a>
                <a href="{{ route('checklists.index', ['period' => $checklist->period_key]) }}" class="btn btn-default btn-sm">
                    <i class="fa fa-arrow-left"></i> Back to List
                </a>
            </div>
        </div>
        <form action="{{ route('checklists.update', $checklist->id) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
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
                <a href="{{ route('checklists.show', $checklist->id) }}" class="btn btn-default">Cancel</a>
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> Update Checklist Item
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
