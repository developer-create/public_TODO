@extends('layouts.app')

@section('title', __('messages.edit'))

@section('content')

<section class="content-header">
    <h1>@lang('messages.edit') — {{ $review->paper_title }}</h1>
</section>

<section class="content">
    {!! Form::model($review, ['route' => ['research_paper_review.update', $review->id], 'method' => 'put', 'id' => 'research_paper_review_form']) !!}
        @component('components.widget', ['class' => 'box-primary'])
            @include('research_paper_review::partials.form', ['years' => $years, 'review' => $review])
        @endcomponent

        <div class="row">
            <div class="col-md-12">
                <button type="submit" class="btn btn-primary">@lang('messages.update')</button>
                <a href="{{ route('research_paper_review.index') }}" class="btn btn-default">@lang('messages.cancel')</a>
            </div>
        </div>
    {!! Form::close() !!}
</section>

@endsection

@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        $('#research_paper_review_form').validate();
        if ($('.select2').length) {
            $('.select2').select2({ width: '100%' });
        }
        if (typeof datepicker_date_format !== 'undefined') {
            $('.datepicker').datepicker({
                autoclose: true,
                format: datepicker_date_format,
                todayHighlight: true
            });
        } else {
            $('.datepicker').datepicker({ autoclose: true, format: 'dd/mm/yyyy', todayHighlight: true });
        }
    });
</script>
@endsection
