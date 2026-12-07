@extends('layouts.app')
@section('title', 'Formulation — Formulas')

@section('content')
<section class="content-header"><h1>Feed Formulas</h1></section>
<section class="content">
    <div class="box box-solid">
        <div class="box-header">
            <a href="{{ route('formulation.formulas.create') }}" class="btn btn-primary pull-right"><i class="fa fa-plus"></i> Add Formula</a>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="formulation_formulas_table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Feed type</th>
                        <th>Animal group</th>
                        <th>Version</th>
                        <th>Status</th>
                        <th>Cost</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</section>
@endsection

@section('javascript')
<script>
$(function () {
    var table = $('#formulation_formulas_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: '{{ route('formulation.formulas.index') }}',
        columns: [
            { data: 'name', name: 'formulation_formulas.name' },
            { data: 'feed_type', name: 'formulation_formulas.feed_type' },
            { data: 'animal_group_name', name: 'animal_group_name' },
            { data: 'version', name: 'formulation_formulas.version' },
            { data: 'status', name: 'formulation_formulas.status' },
            { data: 'calculated_cost_per_unit', name: 'formulation_formulas.calculated_cost_per_unit' },
            { data: 'action', orderable: false, searchable: false }
        ]
    });
    $(document).on('click', '.delete_formula', function () {
        var href = $(this).data('href');
        swal({ title: LANG.sure, icon: 'warning', buttons: true, dangerMode: true }).then(function (ok) {
            if (ok) {
                $.ajax({ method: 'DELETE', url: href, dataType: 'json', success: function (r) {
                    if (r.success) { toastr.success(r.msg); table.ajax.reload(); }
                }});
            }
        });
    });
});
</script>
@endsection
