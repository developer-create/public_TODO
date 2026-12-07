@extends('layouts.app')
@section('title', 'Edit Management Daily Report')

@section('content')
<section class="content-header">
    <h1>Edit Management Daily Report</h1>
</section>

<section class="content">
    {!! Form::open(['url' => action([\App\Http\Controllers\ManagementDailyReportController::class, 'update'], [$report->id]), 'method' => 'put']) !!}
        @include('management_daily_reports.partials.form')
    {!! Form::close() !!}
</section>
@endsection

@section('javascript')
<script type="text/javascript">
    (function () {
        function getCellMarkup(column) {
            if (column === 'status') {
                return '<select class="form-control" data-field="status"><option value="">Please select</option><option value="Incomplete">Incomplete</option><option value="Inprogress">Inprogress</option><option value="Complete">Complete</option></select>';
            }

            if (column === 'expected_completion') {
                return '<input type="date" class="form-control" data-field="expected_completion">';
            }

            if (['description', 'delay_reason', 'action', 'update', 'details', 'remarks'].indexOf(column) !== -1) {
                return '<textarea class="form-control" rows="2" data-field="' + column + '"></textarea>';
            }

            return '<input type="text" class="form-control" data-field="' + column + '">';
        }

        function rebuildIndexes(tbody) {
            var baseName = tbody.getAttribute('data-name');
            var columns = (tbody.getAttribute('data-columns') || '').split(',');

            Array.prototype.forEach.call(tbody.querySelectorAll('tr'), function (tr, rowIndex) {
                columns.forEach(function (column, colIndex) {
                    var field = tr.children[colIndex] ? tr.children[colIndex].querySelector('[data-field]') : null;
                    if (field) {
                        field.setAttribute('name', baseName + '[' + rowIndex + '][' + column + ']');
                    }
                });
            });
        }

        document.addEventListener('click', function (event) {
            var addButton = event.target.closest('.mdr-add-row-inline');
            if (addButton) {
                event.preventDefault();
                var tbody = addButton.closest('tbody');
                var columns = (tbody.getAttribute('data-columns') || '').split(',');
                var tr = document.createElement('tr');

                columns.forEach(function (column) {
                    var td = document.createElement('td');
                    td.innerHTML = getCellMarkup(column);
                    tr.appendChild(td);
                });

                var actionTd = document.createElement('td');
                actionTd.innerHTML = '<button type="button" class="btn btn-xs btn-primary mdr-add-row-inline"><i class="fa fa-plus"></i></button> <button type="button" class="btn btn-xs btn-danger mdr-remove-row"><i class="fa fa-times"></i></button>';
                tr.appendChild(actionTd);
                tbody.appendChild(tr);
                rebuildIndexes(tbody);
                return;
            }

            var removeButton = event.target.closest('.mdr-remove-row');
            if (removeButton) {
                event.preventDefault();
                var removeTbody = removeButton.closest('tbody');
                if (removeTbody.querySelectorAll('tr').length <= 1) {
                    return;
                }
                removeButton.closest('tr').remove();
                rebuildIndexes(removeTbody);
            }
        });
    })();
</script>
@endsection
