@extends('layouts.app')
@section('title', __('assetmanagement::lang.assets_history_report'))
@section('content')
    @includeIf('assetmanagement::layouts.nav')

    <section class="content-header no-print">
        <h1>@lang('assetmanagement::lang.assets_history_report')</h1>
    </section>

    <section class="content no-print">
        @component('components.filters', ['title' => __('report.filters')])
            <div class="col-md-4">
                {!! Form::label('asset_history_filter_asset_id', __('assetmanagement::lang.asset_name') . ':' )!!}
                {!! Form::select('asset_history_filter_asset_id', $assets, $selected_asset_id, ['class' => 'form-control select2', 'placeholder' => __('lang_v1.all'), 'style' => 'width: 100%;']); !!}
            </div>
        @endcomponent
        <div class="box box-solid">
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="assets_history_report_table">
                        <thead>
                            <tr>
                                <th>Created Date</th>
                                <th>@lang('assetmanagement::lang.datetime')</th>
                                <th>@lang('lang_v1.image')</th>
                                <th>@lang('assetmanagement::lang.asset_name')</th>
                                <th>@lang('assetmanagement::lang.asset_code')</th>
                                <th>@lang('event_type')</th>
                                <th>@lang('lang_v1.quantity')</th>
                                <th>@lang('assetmanagement::lang.details')</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
@stop
@section('javascript')
<script type="text/javascript">
    $(document).ready(function () {
        $('#asset_history_filter_asset_id').select2();

        $("#assets_history_report_table").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("asset.reports.history") }}',
                data: function(d) {
                    d.asset_id = $('#asset_history_filter_asset_id').val();
                }
            },
            aaSorting:[[1, 'desc']],
            columns: [
                { data: 'asset_created_at', name: 'asset_created_at' },
                { data: 'event_datetime', name: 'event_datetime' },
                { data: 'image', name: 'image', searchable: false, orderable: false },
                { data: 'asset_name', name: 'asset_name' },
                { data: 'asset_code', name: 'asset_code' },
                { data: 'event_type', name: 'event_type' },
                { data: 'qty', name: 'qty', searchable: false },
                { data: 'event_details', name: 'event_details' },
            ]
        });

        $(document).on('change', '#asset_history_filter_asset_id', function () {
            $("#assets_history_report_table").DataTable().ajax.reload();
        });
    });
</script>
<style>
    .asset-report-image-link {
        display: inline-block;
        position: relative;
        z-index: 1;
    }
    .asset-report-thumb {
        width: 34px;
        height: 34px;
        object-fit: cover;
        border-radius: 3px;
        border: 1px solid #ddd;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        transform-origin: center center;
        background: #fff;
    }
    .asset-report-image-link:hover {
        z-index: 99;
    }
    .asset-report-image-link:hover .asset-report-thumb {
        transform: scale(4.2);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
    }
</style>
@endsection
