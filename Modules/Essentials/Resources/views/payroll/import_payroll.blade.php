<div class="row">
    <div class="col-sm-12">
        {!! Form::open(['url' => action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'importPayroll']), 'method' => 'post', 'enctype' => 'multipart/form-data' ]) !!}
            <div class="row">
                <div class="col-sm-6">
                    <div class="col-sm-8">
                        <div class="form-group">
                            {!! Form::label('payroll_file', __( 'product.file_to_import' ) . ':') !!}
                            {!! Form::file('payroll_file', ['accept'=> '.xls,.xlsx,.csv', 'required' => 'required']); !!}
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <br>
                        <button type="submit" class="btn btn-primary">@lang('messages.submit')</button>
                    </div>
                </div>
            </div>
        {!! Form::close() !!}
        <br><br>
        <div class="row">
            <div class="col-sm-4">
                <a href="{{ action([\Modules\Essentials\Http\Controllers\PayrollController::class, 'downloadPayrollImportTemplate']) }}" class="btn btn-success">
                    <i class="fa fa-download"></i> @lang('lang_v1.download_template_file')
                </a>
            </div>
        </div>
        <br>
        <div class="row">
            <div class="col-md-12">
                <p class="text-muted">@lang('essentials::lang.payroll_import_instructions')</p>
                <div class="table-responsive">
                    <table class="table table-bordered" width="100%">
                        <tr>
                            <th>@lang('lang_v1.col_no')</th>
                            <th>@lang('lang_v1.col_name')</th>
                            <th>@lang('lang_v1.instruction')</th>
                        </tr>
                        <tr><td>1</td><td>@lang('essentials::lang.payroll_group_name')</td><td>@lang('lang_v1.required')</td></tr>
                        <tr><td>2</td><td>@lang('business.location')</td><td>@lang('lang_v1.optional')</td></tr>
                        <tr><td>3</td><td>@lang('essentials::lang.month_year')</td><td>MM/YYYY (@lang('lang_v1.required'))</td></tr>
                        <tr><td>4</td><td>@lang('sale.status')</td><td>draft / final</td></tr>
                        <tr><td>5</td><td>@lang('business.email')</td><td>@lang('lang_v1.required')</td></tr>
                        <tr><td>6</td><td>@lang('essentials::lang.total_work_duration')</td><td>@lang('lang_v1.required')</td></tr>
                        <tr><td>7</td><td>@lang('essentials::lang.duration_unit')</td><td>month / week / day</td></tr>
                        <tr><td>8</td><td>@lang('essentials::lang.amount_per_unit_duartion')</td><td>@lang('lang_v1.required')</td></tr>
                        <tr><td>9-13</td><td>@lang('essentials::lang.attendance_fields')</td><td>@lang('lang_v1.optional')</td></tr>
                        <tr><td>14</td><td>@lang('essentials::lang.attendance_deduction')</td><td>@lang('essentials::lang.attendance_deduction_import_help')</td></tr>
                        <tr><td>15-34</td><td>@lang('essentials::lang.allowances') (1-5)</td><td>@lang('essentials::lang.allowance_deduction_import_help')</td></tr>
                        <tr><td>35-54</td><td>@lang('essentials::lang.deductions') (1-5)</td><td>@lang('essentials::lang.allowance_deduction_import_help')</td></tr>
                        <tr><td>55</td><td>@lang('essentials::lang.gross_amount')</td><td>@lang('lang_v1.required')</td></tr>
                        <tr><td>56</td><td>@lang('brand.note')</td><td>@lang('lang_v1.optional')</td></tr>
                        <tr><td>57</td><td>@lang('purchase.ref_no')</td><td>@lang('lang_v1.optional')</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
