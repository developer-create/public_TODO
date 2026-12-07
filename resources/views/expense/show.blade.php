<div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
        @include('expense.partials.show_details')
        <div class="modal-footer">
            <button type="button" class="btn btn-primary no-print" aria-label="Print"
                onclick="$(this).closest('div.modal-content').printThis();">
                <i class="fa fa-print"></i> @lang('messages.print')
            </button>
            <button type="button" class="btn btn-default no-print" data-dismiss="modal">@lang('messages.close')</button>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        __currency_convert_recursively($('div.modal-lg'));
    });
</script>
