<div class="modal fade expense_project_modal" tabindex="-1" role="dialog" aria-labelledby="gridSystemModalLabel"></div>
<script type="text/javascript">
    $(document).on('submit', 'form#expense_project_add_form', function(e) {
        e.preventDefault();
        var $form = $(this);
        $.ajax({
            method: 'POST',
            url: $form.attr('action'),
            dataType: 'json',
            data: $form.serialize(),
            success: function(result) {
                if (result.success === true && result.project) {
                    $('div.expense_project_modal').modal('hide');
                    toastr.success(result.msg);
                    var $select = $('#expense_project_id');
                    if ($select.find('option[value="' + result.project.id + '"]').length === 0) {
                        var newOption = new Option(result.project.name, result.project.id, true, true);
                        $select.append(newOption);
                    }
                    $select.val(result.project.id).trigger('change');
                    $form[0].reset();
                } else {
                    toastr.error(result.msg || LANG.something_went_wrong);
                }
            },
        });
    });
</script>
