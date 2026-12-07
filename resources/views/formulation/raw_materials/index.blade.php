@extends('layouts.app')
@section('title', 'Formulation — Raw Materials')

@section('content')
<section class="content-header">
    <h1>Raw Materials</h1>
</section>

<section class="content">
    <div class="row">
        <div class="col-md-12">
            @component('components.filters', ['title' => __('report.filters')])
                <div class="col-md-4">
                    <div class="form-group">
                        {!! Form::label('rm_category', 'Category:') !!}
                        {!! Form::select('rm_category', $categories, null, ['class' => 'form-control select2', 'id' => 'rm_category', 'placeholder' => __('report.all'), 'style' => 'width:100%']) !!}
                    </div>
                </div>
            @endcomponent
        </div>
    </div>
    <div class="box box-solid">
        <div class="box-header">
            <a href="{{ route('formulation.raw-materials.create') }}" class="btn btn-primary pull-right"><i class="fa fa-plus"></i> Add Raw Material</a>
        </div>
        <div class="box-body table-responsive">
            <table class="table table-bordered table-striped" id="formulation_raw_materials_table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Min %</th>
                        <th>Max %</th>
                        <th>Available</th>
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
    var table = $('#formulation_raw_materials_table').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: '{{ route('formulation.raw-materials.index') }}',
            data: function (d) { d.category = $('#rm_category').val(); }
        },
        columns: [
            { data: 'code', name: 'code' },
            { data: 'name', name: 'name' },
            { data: 'category', name: 'category' },
            { data: 'price_per_unit', name: 'price_per_unit' },
            { data: 'min_inclusion', name: 'min_inclusion' },
            { data: 'max_inclusion', name: 'max_inclusion' },
            { data: 'is_available', name: 'is_available' },
            { data: 'action', orderable: false, searchable: false }
        ]
    });
    $('#rm_category').change(function () { table.ajax.reload(); });
    $(document).on('click', '.delete_raw_material', function () {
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
