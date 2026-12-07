<script type="text/javascript">
$(document).ready( function () {

	//add allowance row
	$('.add_allowance').click( function() {
        let id = $(this).parent().parent().parent().parent().data('id');
        $this = $(this);
        $.ajax({
            method: "GET",
            dataType: "html",
            data:{
                'employee_id': id,
                'type': 'allowance'
            },
            url: '/hrm/get-allowance-deduction-row',
            success: function(result){
                $this.closest('.allowance_table tbody').append(result);
            }
        });
    });

	//add deduction row
    $('.add_deduction').click( function() {
        let id = $(this).parent().parent().parent().parent().data('id');
        $this = $(this);
        $.ajax({
            method: "GET",
            dataType: "html",
            data:{
                'employee_id': id,
                'type': 'deduction'
            },
            url: '/hrm/get-allowance-deduction-row',
            success: function(result){
                $this.closest('.deductions_table tbody').append(result);
            }
        });
    });

    //remove allowance/deduction row
    $(document).on('click', 'button.remove_tr', function(){
        let id = $(this).parent().parent().parent().parent().data('id');
        $(this).closest('tr').remove();
        calculateTotal(id);
        calculateTotalGrossAmount();
    });

    //toggle allowance/deduction amount type
    $(document).on('change', '.amount_type', function(){
	    let tr = $(this).closest('tr');
	    if ($(this).val() == 'percent') {
	        tr.find('.percent_field').removeClass('hide');
	        tr.find('.value_field').attr('readonly', true);
	    } else {
	        tr.find('.percent_field').addClass('hide');
	        tr.find('.value_field').removeAttr('readonly');
	    }
	});

    //calculate amount per unit duration
	$(document).on('change', '.total', function() {
        let total_duration = __read_number($(this).closest('td').find('input.essentials_duration'));
        let total = __read_number($(this));
        let amount_per_unit_duration = total / total_duration;
        __write_number($(this).closest('td').find('input.essentials_amount_per_unit_duration'), amount_per_unit_duration, false, 2);
        calculateTotal($(this).data('id'));
        calculateTotalGrossAmount();
    });

    $(document).on('change', '.essentials_duration, .essentials_amount_per_unit_duration, input.allowance, input.deduction, input.percent', function() {
        let id = $(this).data('id');
        if ($(this).hasClass('allowance') || $(this).hasClass('deduction')) {
            id = $(this).parent().parent().parent().parent().data('id');
        } else if ($(this).hasClass('percent')) {
            console.log();
            id = $(this).parent().parent().parent().parent().parent().data('id');
        }
        calculateTotal(id);
        calculateTotalGrossAmount();
    });
    $(document).on('change', '.attendance-deduction-input', function() {
        $(this).attr('data-manual', '1');
        let id = $(this).data('id');
        calculateTotal(id);
        calculateTotalGrossAmount();
    });

    function calculateTotal (id) {
        let pay_period = $('#payroll_pay_period_'+id).val();
        let total_duration = __read_number($("input#essentials_duration_"+id));
        let basic_per_day = __read_number($("input#basic_per_day_"+id));
        let performance_per_day = __read_number($("input#performance_per_day_"+id));
        let combined_per_day = basic_per_day + performance_per_day;

        // Amount per unit = basic + performance per day (always ÷30 on server)
        if (combined_per_day > 0) {
            __write_number($("input#essentials_amount_per_unit_duration_"+id), combined_per_day, false, 2);
        }
        let amount_per_unit_duration = combined_per_day > 0 ? combined_per_day : __read_number($("input#essentials_amount_per_unit_duration_"+id));

        // Total = amount per unit duration (basic + performance) × work duration
        let salary_total = total_duration * amount_per_unit_duration;
        __write_number($("input#total_"+id), salary_total, false, 2);

        // Performance earning = full monthly performance configured for employee
        let $performanceRow = $("table#allowance_table_"+id).find('tr.performance-allowance-row');
        let full_performance = __read_number($("input#performance_amount_"+id));
        if ($performanceRow.length && full_performance > 0) {
            __write_number($performanceRow.find('input.allowance'), full_performance, false, 2);
        }

        // Attendance deduction = amount per unit duration × (unpaid + absent + half days)
        let unpaid_leaves = __read_number($("input#unpaid_leaves_"+id));
        let half_day_count = __read_number($("input#half_day_count_"+id));
        let absent_days = __read_number($("input#absent_days_"+id));
        let deduction_days = unpaid_leaves + absent_days + (half_day_count * 0.5);
        let per_day_amount = amount_per_unit_duration > 0 ? amount_per_unit_duration : combined_per_day;
        let suggested_attendance_deduction = deduction_days * per_day_amount;
        if (!isFinite(suggested_attendance_deduction) || suggested_attendance_deduction < 0) {
            suggested_attendance_deduction = 0;
        }
        let $attendanceInput = $("table#deductions_table_"+id).find('input.attendance-deduction-input');
        if ($attendanceInput.length && $attendanceInput.attr('data-manual') !== '1') {
            __write_number($attendanceInput, suggested_attendance_deduction);
        }
        let effectiveAttendanceDeduction = $attendanceInput.length ? __read_number($attendanceInput) : suggested_attendance_deduction;
        $('#attendance_deduction_text_'+id).text(__currency_trans_from_en(effectiveAttendanceDeduction, true));

        //calculate total allowance (performance shown in earnings; already included in salary total)
        let total_allowance = 0;
        let total_allowance_display = 0;
        $("table#allowance_table_"+id).find('tbody tr').each(function () {
            let type = $(this).find('.amount_type').val();
            if (type == 'percent' && !$(this).hasClass('performance-allowance-row')) {
                let percent = __read_number($(this).find('.percent'));
                let monthly_basic = __read_number($("input#monthly_salary_"+id));
                let row_total = __calculate_amount('percentage', percent, monthly_basic);
                __write_number($(this).find('input.allowance'), row_total);
            }
            let row_amount = __read_number($(this).find('input.allowance'));
            total_allowance_display += row_amount;
            if (!$(this).hasClass('performance-allowance-row')) {
                total_allowance += row_amount;
            }
        });
        $('#total_allowances_'+id).text(__currency_trans_from_en(total_allowance_display, true));

        //calculate total deduction (now including the updated attendance deduction input!)
        let total_deduction = 0;
        $('table#deductions_table_'+id).find('tbody tr').each( function(){
            let type = $(this).find('.amount_type').val();
            if (type == 'percent') {
                let percent = __read_number($(this).find('.percent'));
                let row_total = __calculate_amount('percentage', percent, salary_total);
                __write_number($(this).find('input.deduction'), row_total);
            }
            total_deduction += __read_number($(this).find('input.deduction'));
        });
        $('#total_deductions_'+id).text(__currency_trans_from_en(total_deduction, true));

        // Gross = salary total + other earnings - deductions
        var gross_amount = salary_total + total_allowance - total_deduction;
        // Calendar/month: salary total already reflects payable days; add back attendance deduction so it is not subtracted twice
        if (pay_period === 'month' || pay_period === '') {
            gross_amount += effectiveAttendanceDeduction;
        }
        $('#gross_amount_'+id).val(gross_amount);
        $('#gross_amount_text_'+id).text(__currency_trans_from_en(gross_amount, true));
    }

    function calculateTotalGrossAmount () {
        let total_gross_amount = 0;
        $("input.gross_amount").each(function () {
            let gross_amount = __read_number($(this));
            total_gross_amount += gross_amount;
        });
        $('#total_gross_amount').val(total_gross_amount);
    }

    $("table#payroll_table tbody tr").each(function () {
       calculateTotal($(this).data('id'));
       calculateTotalGrossAmount();
    });
});
</script>