<!-- Modal -->
<div class="modal-dialog modal-lg" role="document">
    {!! Form::open(['url' => action([\Modules\AssetManagement\Http\Controllers\AssetController::class, 'update'], [$asset->id]), 'method' => 'put', 'id' => 'asset_form', 'files' => true]) !!}
    <div class="modal-content">
        <div class="modal-header">
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">    <span aria-hidden="true">&times;</span>
            </button>
            <h4 class="modal-title" id="myModalLabel">
                @lang('assetmanagement::lang.edit_asset')
                <small><code>({{$asset->asset_code}})</code></small>
            </h4>
        </div>
        <div class="modal-body">
            @php
                $util = app(\App\Utils\Util::class);
                $decimal_separator = session()->has('currency') ? session('currency')['decimal_separator'] : '.';
                $thousand_separator = session()->has('currency') ? session('currency')['thousand_separator'] : ',';
                $currency_precision = session()->has('business.currency_precision') ? session('business.currency_precision') : 2;
                $quantity_precision = session()->has('business.quantity_precision') ? session('business.quantity_precision') : 2;

                $formatted_quantity = !empty($asset->quantity) ? (function_exists('display_format_quantity') ? display_format_quantity($asset->quantity) : number_format((float)$asset->quantity, $quantity_precision, $decimal_separator, $thousand_separator)) : null;
                $formatted_purchase_date = !empty($asset->purchase_date) ? (function_exists('display_format_date') ? display_format_date($asset->purchase_date) : $util->format_date($asset->purchase_date)) : null;
                $formatted_unit_price = !empty($asset->unit_price) ? (function_exists('display_num_format') ? display_num_format($asset->unit_price) : number_format((float)$asset->unit_price, $currency_precision, $decimal_separator, $thousand_separator)) : null;
                $formatted_total_amount = function_exists('display_num_format') ? display_num_format((float) $asset->quantity * (float) $asset->unit_price) : number_format((float) $asset->quantity * (float) $asset->unit_price, $currency_precision, $decimal_separator, $thousand_separator);
                $formatted_depreciation = !empty($asset->depreciation) ? (function_exists('display_num_format') ? display_num_format($asset->depreciation) : number_format((float)$asset->depreciation, $currency_precision, $decimal_separator, $thousand_separator)) : null;
            @endphp
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('location_id', __('business.business_location') . ':*' )!!}
                        {!! Form::select('location_id', $business_locations, $asset->location_id, ['class' => 'form-control', 'placeholder' => __('messages.please_select'), 'required' => 'required', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('asset_code', __('assetmanagement::lang.asset_code') . ':' )!!}
                        {!! Form::text('asset_code', $asset->asset_code, ['class' => 'form-control', 'placeholder' => __('assetmanagement::lang.asset_code'), 'id' => 'asset_code']); !!}
                        <p class="help-block">
                            @lang('lang_v1.leave_empty_to_autogenerate')
                        </p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('name', __('assetmanagement::lang.asset_name') . ':*' )!!}
                        <div class="input-group">
                            {!! Form::select('name', $asset_names, $asset->asset_code, ['class' => 'form-control select2', 'id' => 'asset_name_dropdown', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;']); !!}
                            {!! Form::text('name_text', null, ['class' => 'form-control hide', 'id' => 'asset_name_text', 'placeholder' => __('assetmanagement::lang.asset_name'), 'disabled']); !!}
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default bg-white btn-flat" id="toggle_asset_name_input" data-toggle="tooltip" title="Add New Name">
                                    <i class="fa fa-plus-circle text-primary fa-lg"></i>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('brand', __('assetmanagement::lang.asset_brand') . ':' )!!}
                        {!! Form::text('brand', $asset->brand, ['class' => 'form-control', 'placeholder' => __('assetmanagement::lang.asset_brand')]); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('quantity', __('lang_v1.quantity') . ':*' )!!}
                        {!! Form::text('quantity', $formatted_quantity, ['class' => 'form-control input_number', 'placeholder' => __('lang_v1.quantity'), 'required', 'min' => 1]); !!}
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('model', __('assetmanagement::lang.model_no') . ':' )!!}
                        {!! Form::text('model', $asset->model, ['class' => 'form-control', 'placeholder' => __('assetmanagement::lang.model_no')]); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    {!! Form::label('serial_no', __('assetmanagement::lang.serial_no') . ':' )!!}
                    {!! Form::text('serial_no', $asset->serial_no, ['class' => 'form-control', 'placeholder' => __('assetmanagement::lang.serial_no')]); !!}
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('category_id', __('assetmanagement::lang.asset_category') . ':' )!!}
                        {!! Form::select('category_id', $asset_category, $asset->category_id, ['class' => 'form-control', 'placeholder' => __('messages.please_select'), 'required' => 'required', 'style' => 'width: 100%;']) !!}
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('purchase_date', __('purchase.purchase_date') . ':' )!!}
                        {!! Form::text('purchase_date', $formatted_purchase_date, ['class' => 'form-control datepicker', 'placeholder' => __('purchase.purchase_date'), 'readonly']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    {!! Form::label('purchase_type', __('assetmanagement::lang.purchase_type') . ':' )!!}
                    {!! Form::select('purchase_type', $purchase_types, $asset->purchase_type, ['class' => 'form-control', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('unit_price', __('sale.unit_price') . ':*' )!!}
                        {!! Form::text('unit_price', $formatted_unit_price, ['class' => 'form-control input_number', 'placeholder' => __('sale.unit_price'), 'required']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('asset_total_amount', __('sale.total') . ':' )!!}
                        {!! Form::text('asset_total_amount', $formatted_total_amount, ['class' => 'form-control input_number', 'id' => 'asset_total_amount', 'placeholder' => __('sale.total'), 'readonly']); !!}
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('depreciation', __('assetmanagement::lang.depreciation') . ':' )!!}
                        {!! Form::text('depreciation', $formatted_depreciation, ['class' => 'form-control input_number', 'placeholder' => __('assetmanagement::lang.depreciation')]); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <div class="form-group">
                            {!! Form::label('image', __('lang_v1.image') . ':') !!}
                            {!! Form::file('image', ['id' => 'upload_asset_image', 'accept' => 'image/*']); !!}
                            <small>
                                <p class="help-block">
                                    @lang('assetmanagement::lang.image_replace_help_text')<br>
                                    @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])
                                </p>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('document', __('Document') . ':') !!}
                        @if(!empty($asset->document))
                            <br>
                            <a href="{{ url('uploads/documents/' . $asset->document) }}" target="_blank" class="btn btn-xs btn-info">
                                <i class="fa fa-download"></i> View/Download Current Document
                            </a>
                            <br><br>
                        @endif
                        {!! Form::file('document', ['id' => 'upload_asset_document']); !!}
                        <small>
                            <p class="help-block">
                                @if(!empty($asset->document))
                                    Leave empty to keep current document<br>
                                @endif
                                @lang('purchase.max_file_size', ['size' => (config('constants.document_size_limit') / 1000000)])<br>
                                All file types accepted
                            </p>
                        </small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('gst', 'GST:' )!!}
                        {!! Form::text('gst', $asset->gst, ['class' => 'form-control', 'placeholder' => 'GST']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('warehouse', 'Warehouse:' )!!}
                        {!! Form::select('warehouse', ['wh no 1' => 'wh no 1', 'wh no 2' => 'wh no 2', 'wh no 3' => 'wh no 3', 'wh no 4' => 'wh no 4', 'wh no 5' => 'wh no 5', 'wh no 6' => 'wh no 6', 'wh no 7' => 'wh no 7', 'wh no 8' => 'wh no 8', 'wh no 9' => 'wh no 9', 'wh no 10' => 'wh no 10', 'wh no 11' => 'wh no 11'], $asset->warehouse, ['class' => 'form-control', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('store_name', 'Store Name:' )!!}
                        {!! Form::select('store_name', ['store 1' => 'store 1', 'store 2' => 'store 2', 'store 3' => 'store 3', 'store 4' => 'store 4', 'store 5' => 'store 5'], $asset->store_name, ['class' => 'form-control', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('department', __('lang_v1.department') . ':' )!!}
                        <div class="input-group">
                            {!! Form::select('department', $departments, $asset->department, ['class' => 'form-control select2', 'id' => 'department_dropdown', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
                            {!! Form::text('department_text', null, ['class' => 'form-control hide', 'id' => 'department_text', 'placeholder' => __('lang_v1.department'), 'disabled']); !!}
                            <span class="input-group-btn">
                                <button type="button" class="btn btn-default bg-white btn-flat" id="toggle_department_input" data-toggle="tooltip" title="Add New Department">
                                    <i class="fa fa-plus-circle text-primary fa-lg"></i>
                                </button>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <div class="checkbox">
                            <label>
                                <input type="checkbox" name="is_allocatable" value="1" @if($asset->is_allocatable) checked @endif>
                                @lang('assetmanagement::lang.is_allocatable')
                            </label>
                            @show_tooltip(__('assetmanagement::lang.allocatable_tooltip'))
                        </div>
                    </div>
                </div>
                <div class="clearfix"></div>
                <div class="col-md-12">
                    {!! Form::label('description', __('lang_v1.description') . ':') !!}
                    {!! Form::textarea('description', $asset->description, ['class' => 'form-control', 'rows' => '3', 'placeholder' => __('lang_v1.description')]); !!}
                </div>
            </div>
            <hr>
            <div class="row">
                <div class="col-md-6">
                    <h4>@lang('lang_v1.warranties')</h4>
                </div>
                <div class="col-md-6">
                    <button type="button" class="btn btn-primary btn-sm pull-right" id="add_more_warranty"><i class="fas fa-plus"></i> @lang('assetmanagement::lang.add_more')</button>
                </div>
                <div class="col-md-12">
                <table class="table" id="asset_warranty_table">
                    <thead>
                        <tr>
                            <th>@lang('business.start_date')</th>
                            <th>@lang('assetmanagement::lang.warranty_months')</th>
                            <th>@lang('assetmanagement::lang.additional_cost')</th>
                            <th>@lang('purchase.additional_notes')</th>
                            <th>&nbsp;</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($asset->warranties as $warranty)
                        @php
                            $warranty_start_date = function_exists('display_format_date') ? display_format_date($warranty->start_date) : $util->format_date($warranty->start_date);
                            $warranty_months = function_exists('display_num_format') ? display_num_format($warranty->months) : number_format((float)$warranty->months, $currency_precision, $decimal_separator, $thousand_separator);
                            $warranty_additional_cost = function_exists('display_num_format') ? display_num_format($warranty->additional_cost) : number_format((float)$warranty->additional_cost, $currency_precision, $decimal_separator, $thousand_separator);
                        @endphp
                        <tr>
                            <td>
                                {!! Form::text('edit_warranty[' . $warranty->id . '][start_date]', $warranty_start_date, ['class' => 'form-control datepicker', 'placeholder' => __('business.start_date'), 'readonly' , 'required']); !!}
                            </td>
                            <td>
                                {!! Form::text('edit_warranty[' . $warranty->id . '][months]', $warranty_months, ['class' => 'form-control input_number', 'placeholder' => __('assetmanagement::lang.warranty_months'), 'required']); !!}
                            </td>
                            <td>
                                {!! Form::text('edit_warranty[' . $warranty->id . '][additional_cost]', $warranty_additional_cost, ['class' => 'form-control input_number', 'placeholder' => __('assetmanagement::lang.additional_cost')]); !!}
                            </td>
                            <td>
                                {!! Form::textarea('edit_warranty[' . $warranty->id . '][additional_note]', $warranty->additional_note, ['class' => 'form-control', 'placeholder' => __('purchase.additional_notes'), 'rows' => 3]); !!}
                            </td>
                            <td><button type="button" class="btn btn-danger btn-sm remove-warranty"><i class="fas fa-times"></i></button></td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal">
                @lang('messages.close')
            </button>
            <button type="submit" class="btn btn-primary">
                @lang('messages.update')
            </button>
        </div>
    </div>
    {!! Form::close() !!}
</div>