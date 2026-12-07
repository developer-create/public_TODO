<script type="text/javascript">
    (function () {
        function headingCellMarkup() {
            return '<input type="hidden" data-field="row_type" value="heading">' +
                '<span class="label label-primary">Heading</span>';
        }

        function pointCellMarkup() {
            return '<input type="hidden" data-field="row_type" value="point">' +
                '<span class="label label-default">Point</span>';
        }

        function textCellMarkup(rowType) {
            if (rowType === 'heading') {
                return '<input type="text" class="form-control input-sm er-heading-input" data-field="text" placeholder="Enter section heading (e.g. Morning tasks)">';
            }
            return '<input type="text" class="form-control input-sm" data-field="text" placeholder="Enter report point">';
        }

        function actionCellMarkup() {
            return '<button type="button" class="btn btn-xs btn-primary er-add-heading" title="Add heading below"><i class="fa fa-list-alt"></i> H</button> ' +
                '<button type="button" class="btn btn-xs btn-info er-add-point" title="Add point below"><i class="fa fa-plus"></i> P</button> ' +
                '<button type="button" class="btn btn-xs btn-danger er-remove-row" title="Remove row"><i class="fa fa-times"></i></button>';
        }

        function createRow(rowType) {
            var tr = document.createElement('tr');
            tr.className = 'er-row er-row-' + rowType;
            tr.setAttribute('data-row-type', rowType);

            var typeTd = document.createElement('td');
            typeTd.innerHTML = rowType === 'heading' ? headingCellMarkup() : pointCellMarkup();
            tr.appendChild(typeTd);

            var textTd = document.createElement('td');
            textTd.innerHTML = textCellMarkup(rowType);
            tr.appendChild(textTd);

            var actionTd = document.createElement('td');
            actionTd.innerHTML = actionCellMarkup();
            tr.appendChild(actionTd);

            return tr;
        }

        function rebuildIndexes(tbody) {
            var baseName = tbody.getAttribute('data-name');

            Array.prototype.forEach.call(tbody.querySelectorAll('tr.er-row'), function (tr, rowIndex) {
                var typeField = tr.querySelector('[data-field="row_type"]');
                var textField = tr.querySelector('[data-field="text"]');
                if (typeField) {
                    typeField.setAttribute('name', baseName + '[' + rowIndex + '][row_type]');
                }
                if (textField) {
                    textField.setAttribute('name', baseName + '[' + rowIndex + '][text]');
                }
            });
        }

        function insertRowAfter(referenceTr, rowType) {
            var tbody = referenceTr.closest('tbody');
            var newRow = createRow(rowType);
            if (referenceTr.nextSibling) {
                tbody.insertBefore(newRow, referenceTr.nextSibling);
            } else {
                tbody.appendChild(newRow);
            }
            rebuildIndexes(tbody);
            var input = newRow.querySelector('[data-field="text"]');
            if (input) {
                input.focus();
            }
        }

        document.addEventListener('click', function (event) {
            var addHeading = event.target.closest('.er-add-heading');
            if (addHeading) {
                event.preventDefault();
                insertRowAfter(addHeading.closest('tr'), 'heading');
                return;
            }

            var addPoint = event.target.closest('.er-add-point');
            if (addPoint) {
                event.preventDefault();
                insertRowAfter(addPoint.closest('tr'), 'point');
                return;
            }

            var removeButton = event.target.closest('.er-remove-row');
            if (removeButton) {
                event.preventDefault();
                var tbody = removeButton.closest('tbody');
                if (tbody.querySelectorAll('tr.er-row').length <= 1) {
                    return;
                }
                removeButton.closest('tr').remove();
                rebuildIndexes(tbody);
            }
        });
    })();
</script>

<style>
    .er-heading-input {
        font-weight: 600;
        background-color: #f9f9f9;
    }
    tr.er-row-heading td {
        background-color: #f4f8fc;
    }
</style>
