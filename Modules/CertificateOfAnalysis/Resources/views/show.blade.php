@extends('layouts.app')

@section('title', $coa->product_name)

@section('content')

<section class="content-header">
    <h1>{{ $coa->product_name }}</h1>
</section>

<section class="content">
    <div class="box box-primary">
        <div class="box-body">
            <p>
                <a href="{{ route('certificate_of_analysis.print', $coa->id) }}" class="btn btn-default" target="_blank"><i class="fa fa-print"></i> @lang('certificate_of_analysis::lang.print')</a>
                <a href="{{ route('certificate_of_analysis.pdf', $coa->id) }}" class="btn btn-danger"><i class="fa fa-download"></i> @lang('certificate_of_analysis::lang.download_pdf')</a>
                <a href="{{ route('certificate_of_analysis.edit', $coa->id) }}" class="btn btn-primary">@lang('messages.edit')</a>
                <a href="{{ route('certificate_of_analysis.index') }}" class="btn btn-default">@lang('messages.cancel')</a>
            </p>
            <dl class="dl-horizontal">
                <dt>@lang('certificate_of_analysis::lang.company_name')</dt><dd>{{ $coa->company_name }}</dd>
                <dt>@lang('certificate_of_analysis::lang.product_name')</dt><dd>{{ $coa->product_name }}</dd>
                <dt>@lang('certificate_of_analysis::lang.batch_no')</dt><dd>{{ $coa->batch_no ?: '—' }}</dd>
                <dt>@lang('certificate_of_analysis::lang.report_no')</dt><dd>{{ $coa->report_no ?: '—' }}</dd>
                <dt>@lang('certificate_of_analysis::lang.report_date')</dt><dd>@if($coa->report_date) @format_date($coa->report_date) @else — @endif</dd>
            </dl>
            <h4>@lang('certificate_of_analysis::lang.key_results')</h4>
            <table class="table table-bordered">
                <thead><tr><th>@lang('certificate_of_analysis::lang.parameter')</th><th>@lang('certificate_of_analysis::lang.specification')</th><th>@lang('certificate_of_analysis::lang.result')</th></tr></thead>
                <tbody>
                    @forelse ($coa->key_results ?? [] as $r)
                        <tr>
                            <td>{{ $r['parameter'] ?? '' }}</td>
                            <td>{{ $r['specification'] ?? '' }}</td>
                            <td>{{ $r['result'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-muted">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>

@endsection
