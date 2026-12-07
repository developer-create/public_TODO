@extends('layouts.app')
@section('title', __('assetmanagement::lang.assets_summary_report'))
@section('content')
    @includeIf('assetmanagement::layouts.nav')

    <section class="content-header no-print">
        <h1>@lang('assetmanagement::lang.assets_summary_report')</h1>
    </section>

    <section class="content no-print">
        <div class="box box-solid">
            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="assets_summary_report_table">
                        <thead>
                            <tr>
                                <th>@lang('lang_v1.image')</th>
                                <th>@lang('assetmanagement::lang.asset_name')</th>
                                <th>@lang('assetmanagement::lang.asset_code')</th>
                                <th>@lang('assetmanagement::lang.total_assets_available')</th>
                                <th>@lang('assetmanagement::lang.assets_consumed')</th>
                                <th>@lang('assetmanagement::lang.assets_allocated')</th>
                                <th>@lang('assetmanagement::lang.assets_in_maintenance')</th>
                                <th>@lang('assetmanagement::lang.total_incoming_assets')</th>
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
        $("#assets_summary_report_table").DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: '{{ route("asset.reports.summary") }}'
            },
            aaSorting:[[0, 'asc']],
            columns: [
                { data: 'image', name: 'image', searchable: false, orderable: false },
                { data: 'asset_name', name: 'assets.name' },
                { data: 'asset_code', name: 'assets.asset_code' },
                { data: 'total_assets_available', name: 'total_assets_available', searchable: false },
                { data: 'assets_consumed', name: 'assets_consumed', searchable: false },
                { data: 'assets_allocated', name: 'assets_allocated', searchable: false },
                { data: 'assets_in_maintenance', name: 'assets_in_maintenance', searchable: false },
                { data: 'total_incoming_assets', name: 'total_incoming_assets', searchable: false },
            ]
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
