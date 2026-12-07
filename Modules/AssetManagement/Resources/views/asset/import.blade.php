@extends('layouts.app')

@section('title', __('assetmanagement::lang.import_assets'))

@section('content')
@includeIf('assetmanagement::layouts.nav')
<section class="content-header">
    <h1>@lang('assetmanagement::lang.import_assets')</h1>
</section>

<section class="content">

    @if(session('status'))
        @if(session('status.success') == 1)
            <div class="alert alert-success alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                {{ session('status.msg') }}
            </div>
        @else
            <div class="alert alert-danger alert-dismissible">
                <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                {{ session('status.msg') }}
            </div>
        @endif
    @endif

    {{-- Instructions --}}
    <div class="row">
        <div class="col-sm-12">
            @component('components.widget', ['class' => 'box-info', 'title' => __('lang_v1.import_instructions')])
                <p><strong>@lang('assetmanagement::lang.import_instructions_note')</strong></p>
                <ul>
                    <li><strong>Column A – Asset Name / Asset Code*</strong>: Enter the asset name for a <em>new</em> asset, or the existing <strong>Asset Code</strong> to add quantity to an existing asset.</li>
                    <li><strong>Column B – Quantity*</strong>: Number of units (default: 1).</li>
                    <li><strong>Column C – Category</strong>: Category name (auto-created if not found).</li>
                    <li><strong>Column D – Location</strong>: Business location name (must exist).</li>
                    <li><strong>Column E – Purchase Date</strong>: Format YYYY-MM-DD (e.g. 2026-04-21).</li>
                    <li><strong>Column F – Unit Price</strong>: Numeric value.</li>
                    <li><strong>Column G – Purchase Type</strong>: owned / rented / leased (default: owned).</li>
                    <li><strong>Column H – Model No</strong>: Optional.</li>
                    <li><strong>Column I – Serial No</strong>: Optional.</li>
                    <li><strong>Column J – GST</strong>: Optional.</li>
                    <li><strong>Column K – Warehouse</strong>: e.g. wh no 1 (optional).</li>
                    <li><strong>Column L – Store Name</strong>: e.g. store 1 (optional).</li>
                    <li><strong>Column M – Department</strong>: Optional.</li>
                    <li><strong>Column N – Description</strong>: Optional.</li>
                    <li><strong>Column O – Is Allocatable</strong>: 1 = Yes, 0 = No.</li>
                    <li><strong>Column P – Depreciation</strong>: Optional numeric value.</li>
                </ul>
                <div class="alert alert-warning">
                    <i class="fa fa-info-circle"></i>
                    <strong>Same Asset Logic:</strong> If the Asset Name / Asset Code in Column A matches an existing asset in the system, the quantity will be <strong>added</strong> to that existing asset (no duplicate created). For a brand-new asset type, a new Asset Code is automatically generated.
                </div>
                <br>
                <a href="{{ route('asset.import.template') }}" class="btn btn-success">
                    <i class="fa fa-download"></i> @lang('lang_v1.download_template_file')
                </a>
            @endcomponent
        </div>
    </div>

    {{-- Upload Form --}}
    <div class="row">
        <div class="col-sm-12">
            @component('components.widget', ['class' => 'box-primary', 'title' => __('lang_v1.file_to_import')])
                {!! Form::open([
                    'action' => '\Modules\AssetManagement\Http\Controllers\ImportAssetController@store',
                    'method' => 'post',
                    'enctype' => 'multipart/form-data'
                ]) !!}
                <div class="row">
                    <div class="col-sm-8">
                        <div class="form-group">
                            {!! Form::label('assets_csv', __('lang_v1.file_to_import') . ':') !!}
                            {!! Form::file('assets_csv', ['accept' => '.xls,.xlsx,.csv', 'required' => 'required']) !!}
                            <p class="help-block">Accepted formats: .csv, .xls, .xlsx</p>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <br>
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="fa fa-upload"></i> @lang('messages.submit')
                        </button>
                    </div>
                </div>
                {!! Form::close() !!}
            @endcomponent
        </div>
    </div>

</section>
@endsection
