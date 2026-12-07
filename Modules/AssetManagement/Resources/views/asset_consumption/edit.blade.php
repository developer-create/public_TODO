<div class="modal-dialog" role="document">
    {!! Form::open(['url' => action([\Modules\AssetManagement\Http\Controllers\AssetConsumptionController::class, 'update'], [$consumption->id]), 'id' => 'asset_consumption_form', 'method' => 'put']) !!}
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title">
                    @lang('assetmanagement::lang.edit') - @lang('assetmanagement::lang.asset_consumption')
                </h4>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('asset_id', __('assetmanagement::lang.asset_name') . ':*' )!!}
                            {!! Form::select('asset_id', $assets['assets'], $consumption->asset_id, ['class' => 'form-control select2', 'id' => 'consume_asset_id', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;'], $assets['attributes']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('asset_code', __('assetmanagement::lang.asset_code') . ':' )!!}
                            {!! Form::text('asset_code', null, ['class' => 'form-control', 'id' => 'consume_asset_code', 'readonly']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('asset_category', __('assetmanagement::lang.asset_category') . ':' )!!}
                            {!! Form::text('asset_category', null, ['class' => 'form-control', 'id' => 'consume_asset_category', 'readonly']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('asset_image', __('lang_v1.image') . ':' )!!}
                            <div>
                                <img id="consume_asset_image" src="" alt="Asset Image" style="display:none;width:45px;height:45px;object-fit:cover;border-radius:3px;border:1px solid #ddd;">
                                <span id="consume_asset_no_image" class="text-muted">--</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('quantity', __('assetmanagement::lang.consume_quantity') . ':*' )!!}
                            {!! Form::text('quantity', display_format_quantity($consumption->quantity), ['class' => 'form-control input_number', 'id' => 'consume_quantity', 'placeholder' => __('assetmanagement::lang.consume_quantity'), 'required', 'min' => 1]); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('remaining_qty', __('assetmanagement::lang.remaining_quantity') . ':' )!!}
                            {!! Form::text('remaining_qty', null, ['class' => 'form-control', 'id' => 'consume_remaining_qty', 'readonly']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('warehouse', 'Warehouse:*' )!!}
                            {!! Form::select('warehouse', $warehouse_options, $consumption->warehouse, ['class' => 'form-control select2', 'placeholder' => __('messages.please_select'), 'required', 'style' => 'width: 100%;']); !!}
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('consumption_date', __('assetmanagement::lang.consumption_date') . ':*' )!!}
                            {!! Form::text('consumption_date', !empty($consumption->transaction_datetime) ? display_format_date($consumption->transaction_datetime) : null, ['class' => 'form-control datepicker', 'placeholder' => __('assetmanagement::lang.consumption_date'), 'readonly', 'required']); !!}
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            {!! Form::label('department', __('lang_v1.department') . ':' )!!}
                            {!! Form::select('department', $departments, $consumption->department, ['class' => 'form-control select2', 'id' => 'consume_department', 'placeholder' => __('messages.please_select'), 'style' => 'width: 100%;']); !!}
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="form-group">
                            {!! Form::label('reason', __('assetmanagement::lang.remark') . ':' )!!}
                            {!! Form::textarea('reason', $consumption->reason, ['class' => 'form-control', 'rows' => '3', 'placeholder' => __('assetmanagement::lang.remark')]); !!}
                        </div>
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
