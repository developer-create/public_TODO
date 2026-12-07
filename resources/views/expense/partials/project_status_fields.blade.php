<div class="col-sm-4">
    <div class="form-group">
        {!! Form::label('expense_status', __('expense.expense_status') . ':') !!}
        {!! Form::select('expense_status', $expense_statuses, $selected_expense_status ?? null, ['class' => 'form-control select2', 'id' => 'expense_status']) !!}
    </div>
</div>
<div class="col-sm-4">
    <div class="form-group">
        {!! Form::label('expense_project_id', __('expense.project_name') . ':') !!}
        <div class="input-group">
            {!! Form::select('expense_project_id', $expense_projects, $selected_expense_project_id ?? null, ['class' => 'form-control select2', 'id' => 'expense_project_id']) !!}
            <span class="input-group-btn">
                <button type="button" class="btn btn-default bg-white btn-flat btn-modal" data-href="{{ action([\App\Http\Controllers\ExpenseProjectController::class, 'create']) }}" data-container=".expense_project_modal" title="@lang('expense.add_expense_project')">
                    <i class="fa fa-plus-circle text-primary fa-lg"></i>
                </button>
            </span>
        </div>
    </div>
</div>
