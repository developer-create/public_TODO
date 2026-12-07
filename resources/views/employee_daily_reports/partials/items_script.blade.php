<script type="text/javascript">
    $(document).ready(function () {
        var pointsBaseUrl = @json(url('employee-daily-reports/report-points'));
        var itemsByPoint = @json($items_by_point ?? []);
        var initialReportId = @json(old('employee_report_id', isset($report) ? $report->employee_report_id : null));
        var employeeDepartmentMap = @json($employee_department_map ?? []);

        function syncDepartmentFromEmployee() {
            var userId = $('#edr_user_id').val();
            var info = employeeDepartmentMap[userId] || employeeDepartmentMap[parseInt(userId, 10)] || null;
            if (info) {
                $('#department_display').val(info.department_name || '-');
                $('#department_id').val(info.department_id || '');
            } else {
                $('#department_display').val('-');
                $('#department_id').val('');
            }
        }

        $('#report_date').datepicker({
            autoclose: true,
            format: datepicker_date_format
        });

        function escapeHtml(text) {
            return $('<div>').text(text || '').html();
        }

        function getItemData(pointId) {
            return itemsByPoint[pointId] || { is_checked: false, remark: '', action: '' };
        }

        function buildPointsRows(points) {
            var $body = $('#edr_points_body');
            $body.empty();

            if (!points || !points.length) {
                $('#edr_points_table').hide();
                $('#edr_points_hint').text('No points defined for this employee report.').show();
                return;
            }

            $('#edr_points_hint').hide();
            $('#edr_points_table').show();

            var itemIndex = 0;
            $.each(points, function (index, point) {
                var rowType = point.row_type || 'point';
                var label = escapeHtml(point.point);

                if (rowType === 'heading') {
                    var headingRow = '<tr class="active">' +
                        '<td colspan="4"><strong><i class="fa fa-list-alt"></i> ' + label + '</strong></td>' +
                        '</tr>';
                    $body.append(headingRow);
                    return;
                }

                var data = getItemData(point.id);
                var checked = data.is_checked ? 'checked' : '';
                var remark = escapeHtml(data.remark);
                var action = escapeHtml(data.action);

                var row = '<tr>' +
                    '<td style="padding-left: 20px;">' + label + '</td>' +
                    '<td class="text-center">' +
                    '<input type="hidden" name="items[' + itemIndex + '][employee_report_point_id]" value="' + point.id + '">' +
                    '<input type="checkbox" name="items[' + itemIndex + '][is_checked]" value="1" ' + checked + ' class="input-icheck" title="Mark as done">' +
                    '</td>' +
                    '<td><input type="text" class="form-control input-sm" name="items[' + itemIndex + '][remark]" value="' + remark + '" placeholder="Remark"></td>' +
                    '<td><input type="text" class="form-control input-sm" name="items[' + itemIndex + '][action]" value="' + action + '" placeholder="Action taken"></td>' +
                    '</tr>';
                $body.append(row);
                itemIndex++;
            });

            $('input.input-icheck').iCheck({
                checkboxClass: 'icheckbox_square-blue'
            });
        }

        function loadReportPoints(reportId, resetItems) {
            if (!reportId) {
                $('#edr_points_body').empty();
                $('#edr_points_table').hide();
                $('#edr_points_hint').text('Select an employee report to load points.').show();
                return;
            }

            if (resetItems) {
                itemsByPoint = {};
            }

            var url = pointsBaseUrl + '/' + reportId;
            $.ajax({
                method: 'GET',
                url: url,
                dataType: 'json',
                success: function (result) {
                    buildPointsRows(result.points || []);
                },
                error: function () {
                    toastr.error('Unable to load report points.');
                }
            });
        }

        $('#employee_report_id').on('change', function () {
            loadReportPoints($(this).val(), true);
        });

        $('#edr_user_id').on('change', function () {
            syncDepartmentFromEmployee();
        });

        syncDepartmentFromEmployee();

        if (initialReportId) {
            loadReportPoints(initialReportId, false);
        }
    });
</script>
