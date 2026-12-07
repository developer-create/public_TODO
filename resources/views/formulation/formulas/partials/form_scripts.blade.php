<script>
$(function () {
    var rmOptions = @json($raw_materials->map(function ($r) { return ['id' => $r->id, 'name' => $r->name]; }));
    var nutrientOptions = @json($nutrients->map(function ($n) { return ['id' => $n->id, 'name' => $n->name]; }));
    var ingIdx = $('#formula_ingredients_table tbody tr').length;
    var conIdx = $('#formula_constraints_table tbody tr').length;

    function buildSelect(name, options) {
        var html = '<select name="'+name+'" class="form-control"><option value="">Select</option>';
        options.forEach(function (o) {
            html += '<option value="'+o.id+'">'+o.name+'</option>';
        });
        return html + '</select>';
    }

    $('#add_ingredient_row').click(function () {
        var i = ingIdx++;
        $('#formula_ingredients_table tbody').append(
            '<tr><td>'+buildSelect('ingredients['+i+'][raw_material_id]', rmOptions)+'</td>'+
            '<td><input class="form-control" name="ingredients['+i+'][min_inclusion]" value="0"></td>'+
            '<td><input class="form-control" name="ingredients['+i+'][max_inclusion]" value="100"></td>'+
            '<td><input class="form-control" name="ingredients['+i+'][inclusion_percent]"></td>'+
            '<td><button type="button" class="btn btn-xs btn-danger remove_ingredient_row">×</button></td></tr>'
        );
    });
    $('#add_constraint_row').click(function () {
        var i = conIdx++;
        $('#formula_constraints_table tbody').append(
            '<tr><td>'+buildSelect('constraints['+i+'][nutrient_id]', nutrientOptions)+'</td>'+
            '<td><input class="form-control" name="constraints['+i+'][min_value]"></td>'+
            '<td><input class="form-control" name="constraints['+i+'][max_value]"></td>'+
            '<td><button type="button" class="btn btn-xs btn-danger remove_constraint_row">×</button></td></tr>'
        );
    });
    $(document).on('click', '.remove_ingredient_row, .remove_constraint_row', function () {
        if ($(this).closest('tbody').find('tr').length > 1) $(this).closest('tr').remove();
    });
});
</script>
