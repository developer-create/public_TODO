<script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

<script>
$(document).ready(function() {
    let monthlyTrendChartInstance = null;
    let expenseCategoryChartInstance = null;
    let paymentStatusChartInstance = null;
    let dashboardCurrencySymbol = '₹';
    let currentSelectedCategory = null;
    let currentSelectedStatus = null;

    // Helper: Indian currency formatting
    function formatIndianCurrency(num) {
        if (num === null || num === undefined || isNaN(num)) return dashboardCurrencySymbol + ' 0';
        num = Math.round(Number(num));
        let numStr = Math.abs(num).toString();
        let lastThree = numStr.substring(numStr.length - 3);
        let otherNumbers = numStr.substring(0, numStr.length - 3);
        if (otherNumbers !== '') {
            lastThree = ',' + lastThree;
        }
        let res = otherNumbers.replace(/\B(?=(\d{2})+(?!\d))/g, ",") + lastThree;
        return (num < 0 ? '-' : '') + dashboardCurrencySymbol + ' ' + res;
    }

    // Helper: Compact currency formatting (e.g. 12.45L, 50K)
    function formatCompactCurrency(num) {
        if (num === null || num === undefined || isNaN(num)) return dashboardCurrencySymbol + ' 0';
        num = Number(num);
        if (Math.abs(num) >= 10000000) {
            return dashboardCurrencySymbol + ' ' + (num / 10000000).toFixed(2) + 'Cr';
        } else if (Math.abs(num) >= 100000) {
            return dashboardCurrencySymbol + ' ' + (num / 100000).toFixed(2) + 'L';
        } else if (Math.abs(num) >= 1000) {
            return dashboardCurrencySymbol + ' ' + (num / 1000).toFixed(1) + 'K';
        }
        return formatIndianCurrency(num);
    }

    // Initialize Dashboard Date Range Picker (Synced with main filter)
    if ($('#dash_expense_date_range').length) {
        let initialStartDate = $('#expense_date_range').data('daterangepicker') ? 
            $('#expense_date_range').data('daterangepicker').startDate : moment().startOf('year');
        let initialEndDate = $('#expense_date_range').data('daterangepicker') ? 
            $('#expense_date_range').data('daterangepicker').endDate : moment().endOf('year');

        $('#dash_expense_date_range').daterangepicker(
            typeof dateRangeSettings !== 'undefined' ? dateRangeSettings : {
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'This Financial Year': [moment().month() >= 3 ? moment().month(3).startOf('month') : moment().subtract(1, 'year').month(3).startOf('month'), moment().month() >= 3 ? moment().add(1, 'year').month(2).endOf('month') : moment().month(2).endOf('month')]
                },
                startDate: initialStartDate,
                endDate: initialEndDate
            },
            function(start, end) {
                let formatted = start.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + 
                    ' ~ ' + end.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD');
                $('#dash_expense_date_range').val(formatted);
                $('#expense_date_range').val(formatted);
                if ($('#expense_date_range').data('daterangepicker')) {
                    $('#expense_date_range').data('daterangepicker').setStartDate(start);
                    $('#expense_date_range').data('daterangepicker').setEndDate(end);
                }
                updateActiveFilterTags();
                reloadTableAndDashboard();
            }
        );

        // Copy initial value from main filter if present
        if ($('#expense_date_range').val()) {
            $('#dash_expense_date_range').val($('#expense_date_range').val());
        }
    }

    // Sync Dropdowns: Dashboard <-> Main Filters
    $('#dash_category_filter').on('change', function() {
        let val = $(this).val();
        currentSelectedCategory = val || null;
        $('select#expense_category_id').val(val).trigger('change.select2');
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    $('select#expense_category_id').on('change', function() {
        let val = $(this).val();
        currentSelectedCategory = val || null;
        if ($('#dash_category_filter').val() !== val) {
            $('#dash_category_filter').val(val).trigger('change.select2');
        }
    });

    $('#dash_account_filter').on('change', function() {
        let val = $(this).val();
        $('select#expense_payment_account_filter').val(val).trigger('change.select2');
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    $('select#expense_payment_account_filter').on('change', function() {
        let val = $(this).val();
        if ($('#dash_account_filter').val() !== val) {
            $('#dash_account_filter').val(val).trigger('change.select2');
        }
    });

    // Main filters trigger dashboard reload
    $('select#location_id, select#expense_for, select#expense_contact_filter, \
        select#expense_payment_status, select#expense_sub_category_id_filter, \
        select#expense_status_filter, select#expense_project_filter').on('change', function() {
        updateActiveFilterTags();
        loadExpenseDashboardData();
    });

    // Date range change in main filter syncs dashboard
    $('#expense_date_range').on('apply.daterangepicker', function(ev, picker) {
        $('#dash_expense_date_range').val(
            picker.startDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + 
            ' ~ ' + picker.endDate.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD')
        );
        updateActiveFilterTags();
        loadExpenseDashboardData();
    });

    // Year selection for trend chart
    $('#trend_year_select').on('change', function() {
        loadExpenseDashboardData();
    });

    // Toggle Dashboard Visibility
    $('#btn_toggle_dashboard').on('click', function() {
        $('#expenseDashboardBody').slideToggle(200, function() {
            let isVisible = $(this).is(':visible');
            if (isVisible) {
                $('#dash_toggle_icon').removeClass('fa-chevron-down').addClass('fa-chevron-up');
                $('#dash_toggle_text').text('Hide Dashboard');
                localStorage.setItem('exp_dash_visible', '1');
            } else {
                $('#dash_toggle_icon').removeClass('fa-chevron-up').addClass('fa-chevron-down');
                $('#dash_toggle_text').text('Show Dashboard');
                localStorage.setItem('exp_dash_visible', '0');
            }
        });
    });

    // Restore Dashboard visibility state
    if (localStorage.getItem('exp_dash_visible') === '0') {
        $('#expenseDashboardBody').hide();
        $('#dash_toggle_icon').removeClass('fa-chevron-up').addClass('fa-chevron-down');
        $('#dash_toggle_text').text('Show Dashboard');
    }

    // Reset All Filters
    $('#btn_reset_dash_filters').on('click', function() {
        currentSelectedCategory = null;
        currentSelectedStatus = null;

        $('#dash_category_filter').val('').trigger('change.select2');
        $('select#expense_category_id').val('').trigger('change.select2');

        if ($('#dash_account_filter').length) {
            $('#dash_account_filter').val('').trigger('change.select2');
            $('select#expense_payment_account_filter').val('').trigger('change.select2');
        }

        $('select#expense_payment_status').val('').trigger('change.select2');
        $('select#expense_status_filter').val('').trigger('change.select2');
        $('select#expense_project_filter').val('').trigger('change.select2');
        $('select#expense_sub_category_id_filter').val('').trigger('change.select2');
        if ($('select#location_id').length) $('select#location_id').val('').trigger('change.select2');
        if ($('select#expense_for').length) $('select#expense_for').val('').trigger('change.select2');

        $('.exp-kpi-card').removeClass('active-card');
        $('.exp-category-card').removeClass('active-cat-card');
        $('.exp-status-legend-item').removeClass('active-status');

        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    // Update active filter tags chips
    function updateActiveFilterTags() {
        let tagsHtml = '';
        let catText = $('select#expense_category_id option:selected').text();
        let catVal = $('select#expense_category_id').val();
        if (catVal && catText && catText !== 'All' && catText !== 'All Categories') {
            tagsHtml += `<span class="exp-filter-pill">Category: ${catText} <span class="exp-filter-pill-close" data-clear="category">&times;</span></span>`;
        }

        let statusVal = $('select#expense_payment_status').val();
        if (statusVal) {
            tagsHtml += `<span class="exp-filter-pill">Payment: ${statusVal.toUpperCase()} <span class="exp-filter-pill-close" data-clear="payment_status">&times;</span></span>`;
        }

        let expStatusVal = $('select#expense_status_filter').val();
        if (expStatusVal) {
            tagsHtml += `<span class="exp-filter-pill">Status: ${expStatusVal.toUpperCase()} <span class="exp-filter-pill-close" data-clear="expense_status">&times;</span></span>`;
        }

        let accText = $('select#expense_payment_account_filter option:selected').text();
        let accVal = $('select#expense_payment_account_filter').val();
        if (accVal && accText && accText !== 'All') {
            tagsHtml += `<span class="exp-filter-pill">Account: ${accText} <span class="exp-filter-pill-close" data-clear="account">&times;</span></span>`;
        }

        if (tagsHtml !== '') {
            $('#exp_active_filter_tags').html(tagsHtml).show();
        } else {
            $('#exp_active_filter_tags').html('').hide();
        }
    }

    // Remove single filter via tag click
    $(document).on('click', '.exp-filter-pill-close', function() {
        let toClear = $(this).data('clear');
        if (toClear === 'category') {
            currentSelectedCategory = null;
            $('select#expense_category_id').val('').trigger('change.select2');
            $('#dash_category_filter').val('').trigger('change.select2');
        } else if (toClear === 'payment_status') {
            currentSelectedStatus = null;
            $('select#expense_payment_status').val('').trigger('change.select2');
            $('.exp-status-legend-item').removeClass('active-status');
        } else if (toClear === 'expense_status') {
            $('select#expense_status_filter').val('').trigger('change.select2');
        } else if (toClear === 'account') {
            $('select#expense_payment_account_filter').val('').trigger('change.select2');
            if ($('#dash_account_filter').length) $('#dash_account_filter').val('').trigger('change.select2');
        }
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    // Reload Datatable & Dashboard together
    function reloadTableAndDashboard() {
        if (typeof expense_table !== 'undefined' && expense_table !== null) {
            expense_table.ajax.reload();
        }
        loadExpenseDashboardData();
    }

    // KPI Card Click Handlers
    $('#kpi_card_total').on('click', function() {
        $('.exp-kpi-card').removeClass('active-card');
        $(this).addClass('active-card');
        $('select#expense_payment_status').val('').trigger('change.select2');
        $('select#expense_status_filter').val('').trigger('change.select2');
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    $('#kpi_card_this_month').on('click', function() {
        $('.exp-kpi-card').removeClass('active-card');
        $(this).addClass('active-card');
        let start = moment().startOf('month');
        let end = moment().endOf('month');
        let formatted = start.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + 
            ' ~ ' + end.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD');
        $('#dash_expense_date_range').val(formatted);
        $('#expense_date_range').val(formatted);
        if ($('#expense_date_range').data('daterangepicker')) {
            $('#expense_date_range').data('daterangepicker').setStartDate(start);
            $('#expense_date_range').data('daterangepicker').setEndDate(end);
        }
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    $('#kpi_card_pending, #btn_filter_pending_approvals').on('click', function() {
        $('.exp-kpi-card').removeClass('active-card');
        $('#kpi_card_pending').addClass('active-card');
        $('select#expense_status_filter').val('requested').trigger('change.select2');
        updateActiveFilterTags();
        reloadTableAndDashboard();
        $('html, body').animate({
            scrollTop: $('#expense_table').offset().top - 100
        }, 400);
    });

    $('#kpi_card_unpaid').on('click', function() {
        $('.exp-kpi-card').removeClass('active-card');
        $(this).addClass('active-card');
        $('select#expense_payment_status').val('due').trigger('change.select2');
        updateActiveFilterTags();
        reloadTableAndDashboard();
        $('html, body').animate({
            scrollTop: $('#expense_table').offset().top - 100
        }, 400);
    });

    // View all categories button
    $('#btn_view_all_categories').on('click', function() {
        currentSelectedCategory = null;
        $('select#expense_category_id').val('').trigger('change.select2');
        $('#dash_category_filter').val('').trigger('change.select2');
        $('.exp-category-card').removeClass('active-cat-card');
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    // Payment Status Legend item click
    $(document).on('click', '.exp-status-legend-item', function() {
        let status = $(this).data('status');
        if (currentSelectedStatus === status) {
            currentSelectedStatus = null;
            $('select#expense_payment_status').val('').trigger('change.select2');
            $('.exp-status-legend-item').removeClass('active-status');
        } else {
            currentSelectedStatus = status;
            $('select#expense_payment_status').val(status).trigger('change.select2');
            $('.exp-status-legend-item').removeClass('active-status');
            $(this).addClass('active-status');
        }
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    // Category Card click in grid
    $(document).on('click', '.exp-category-card', function() {
        let catId = $(this).data('category-id');
        if (currentSelectedCategory == catId) {
            currentSelectedCategory = null;
            $('select#expense_category_id').val('').trigger('change.select2');
            $('#dash_category_filter').val('').trigger('change.select2');
            $('.exp-category-card').removeClass('active-cat-card');
        } else {
            currentSelectedCategory = catId;
            $('select#expense_category_id').val(catId).trigger('change.select2');
            $('#dash_category_filter').val(catId).trigger('change.select2');
            $('.exp-category-card').removeClass('active-cat-card');
            $(this).addClass('active-cat-card');
        }
        updateActiveFilterTags();
        reloadTableAndDashboard();
    });

    // Category Legend item click
    $(document).on('click', '.exp-cat-legend-item', function() {
        let catId = $(this).data('category-id');
        if (catId) {
            currentSelectedCategory = catId;
            $('select#expense_category_id').val(catId).trigger('change.select2');
            $('#dash_category_filter').val(catId).trigger('change.select2');
            updateActiveFilterTags();
            reloadTableAndDashboard();
        }
    });

    // Approve / Reject AJAX actions in Approvals Table
    $(document).on('click', '.btn-approve-exp', function(e) {
        e.preventDefault();
        let expId = $(this).data('id');
        let $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: '/expenses/update-status/' + expId,
            type: 'POST',
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: 'approved'
            },
            success: function(res) {
                if (res.success) {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.msg || 'Expense approved successfully!');
                    }
                    reloadTableAndDashboard();
                } else {
                    if (typeof toastr !== 'undefined') toastr.error(res.msg || 'Failed to approve');
                    $btn.prop('disabled', false).text('Approve');
                }
            },
            error: function() {
                if (typeof toastr !== 'undefined') toastr.error('An error occurred');
                $btn.prop('disabled', false).text('Approve');
            }
        });
    });

    $(document).on('click', '.btn-reject-exp', function(e) {
        e.preventDefault();
        let expId = $(this).data('id');
        let $btn = $(this);

        let doReject = function() {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');
            $.ajax({
                url: '/expenses/update-status/' + expId,
                type: 'POST',
                data: {
                    _token: $('meta[name="csrf-token"]').attr('content'),
                    status: 'rejected'
                },
                success: function(res) {
                    if (res.success) {
                        if (typeof toastr !== 'undefined') {
                            toastr.info(res.msg || 'Expense rejected');
                        }
                        reloadTableAndDashboard();
                    } else {
                        if (typeof toastr !== 'undefined') toastr.error(res.msg || 'Failed to reject');
                        $btn.prop('disabled', false).text('Reject');
                    }
                },
                error: function() {
                    if (typeof toastr !== 'undefined') toastr.error('An error occurred');
                    $btn.prop('disabled', false).text('Reject');
                }
            });
        };

        if (typeof swal !== 'undefined') {
            swal({
                title: 'Reject this expense?',
                text: 'Are you sure you want to reject this expense request?',
                icon: 'warning',
                buttons: true,
                dangerMode: true,
            }).then(function(willReject) {
                if (willReject) {
                    doReject();
                }
            });
        } else {
            if (confirm('Reject this expense request?')) {
                doReject();
            }
        }
    });

    // Main Function: Load Dashboard Data from Server
    function loadExpenseDashboardData() {
        let params = {
            location_id: $('select#location_id').val(),
            expense_for: $('select#expense_for').val(),
            contact_id: $('select#expense_contact_filter').val(),
            expense_category_id: $('select#expense_category_id').val(),
            expense_sub_category_id: $('select#expense_sub_category_id_filter').val(),
            payment_status: $('select#expense_payment_status').val(),
            payment_account_id: $('select#expense_payment_account_filter').val(),
            expense_status: $('select#expense_status_filter').val(),
            expense_project_id: $('select#expense_project_filter').val(),
            year: $('#trend_year_select').val() || new Date().getFullYear()
        };

        if ($('#expense_date_range').data('daterangepicker')) {
            params.start_date = $('#expense_date_range').data('daterangepicker').startDate.format('YYYY-MM-DD');
            params.end_date = $('#expense_date_range').data('daterangepicker').endDate.format('YYYY-MM-DD');
        }

        $.ajax({
            url: '/expenses/dashboard-data',
            type: 'GET',
            data: params,
            dataType: 'json',
            success: function(response) {
                if (!response.success) return;

                if (response.currency_symbol) {
                    dashboardCurrencySymbol = response.currency_symbol;
                }

                renderKpiMetrics(response.kpis);
                renderYearOptions(response.years, response.selected_year);
                renderMonthlyTrendChart(response.monthly_trend);
                renderCategoryChart(response.categories_distribution, response.categories_total);
                renderPaymentStatusChart(response.payment_status_distribution);
                renderCategoriesGrid(response.categories_grid);
                renderRecentExpenses(response.recent_expenses);
                renderPendingExpenses(response.pending_expenses);
            },
            error: function(err) {
                console.error("Failed to load expense dashboard data", err);
            }
        });
    }

    // 1. Render KPIs
    function renderKpiMetrics(kpis) {
        if (!kpis) return;

        $('#kpi_total_expenses').text(formatIndianCurrency(kpis.total_expenses));
        $('#kpi_this_month_expenses').text(formatIndianCurrency(kpis.this_month_expenses));
        $('#kpi_pending_amount').text(formatIndianCurrency(kpis.pending_approvals_amount));
        $('#kpi_unpaid_amount').text(formatIndianCurrency(kpis.unpaid_expenses_amount));

        $('#kpi_pending_count').text(kpis.pending_approvals_count + ' requests');
        $('#kpi_unpaid_count').text(kpis.unpaid_bills_count + ' bills');

        // Total Expenses pct badge
        let totalPct = Number(kpis.total_expenses_pct) || 0;
        if (totalPct >= 0) {
            $('#kpi_total_pct_badge').removeClass('exp-badge-danger').addClass('exp-badge-success')
                .html(`<i class="fas fa-arrow-up"></i> ${totalPct}%`);
        } else {
            $('#kpi_total_pct_badge').removeClass('exp-badge-success').addClass('exp-badge-danger')
                .html(`<i class="fas fa-arrow-down"></i> ${Math.abs(totalPct)}%`);
        }

        // This Month pct badge
        let monthPct = Number(kpis.this_month_pct) || 0;
        if (monthPct >= 0) {
            $('#kpi_month_pct_badge').removeClass('exp-badge-danger').addClass('exp-badge-success')
                .html(`<i class="fas fa-arrow-up"></i> ${monthPct}%`);
        } else {
            $('#kpi_month_pct_badge').removeClass('exp-badge-success').addClass('exp-badge-danger')
                .html(`<i class="fas fa-arrow-down"></i> ${Math.abs(monthPct)}%`);
        }
    }

    // 2. Render Year Dropdown
    function renderYearOptions(years, selectedYear) {
        if (!years || !years.length) return;
        let currentVal = $('#trend_year_select').val();
        let html = '';
        years.forEach(function(yr) {
            html += `<option value="${yr}" ${yr == selectedYear ? 'selected' : ''}>${yr}</option>`;
        });
        $('#trend_year_select').html(html);
        if (currentVal && years.includes(Number(currentVal))) {
            $('#trend_year_select').val(currentVal);
        }
    }

    // 3. Render Monthly Expense Trend Line Chart
    function renderMonthlyTrendChart(trendData) {
        let canvas = document.getElementById('monthlyTrendChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        let labels = [];
        let dataPoints = [];
        trendData.forEach(function(item) {
            labels.push(item.label);
            dataPoints.push(item.amount);
        });

        // Create gradient fill
        let gradient = ctx.createLinearGradient(0, 0, 0, 240);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.22)');
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0.00)');

        if (monthlyTrendChartInstance) {
            monthlyTrendChartInstance.destroy();
        }

        monthlyTrendChartInstance = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Expenses',
                    data: dataPoints,
                    borderColor: '#2563EB',
                    borderWidth: 2.5,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#2563EB',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 7,
                    pointHoverBackgroundColor: '#1D4ED8',
                    pointHoverBorderColor: '#FFFFFF',
                    pointHoverBorderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        titleFont: { size: 12, weight: '600' },
                        bodyFont: { size: 13, weight: '700' },
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                return ' ' + formatIndianCurrency(context.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#64748B', font: { size: 11, weight: '500' } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: '#F1F5F9' },
                        ticks: {
                            color: '#64748B',
                            font: { size: 11 },
                            callback: function(val) {
                                return formatCompactCurrency(val);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0) {
                        let idx = elements[0].index;
                        let selectedYear = $('#trend_year_select').val() || new Date().getFullYear();
                        let startMonth = moment([selectedYear, idx]).startOf('month');
                        let endMonth = moment([selectedYear, idx]).endOf('month');
                        let formatted = startMonth.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD') + 
                            ' ~ ' + endMonth.format(typeof moment_date_format !== 'undefined' ? moment_date_format : 'YYYY-MM-DD');
                        $('#dash_expense_date_range').val(formatted);
                        $('#expense_date_range').val(formatted);
                        if ($('#expense_date_range').data('daterangepicker')) {
                            $('#expense_date_range').data('daterangepicker').setStartDate(startMonth);
                            $('#expense_date_range').data('daterangepicker').setEndDate(endMonth);
                        }
                        updateActiveFilterTags();
                        reloadTableAndDashboard();
                    }
                }
            }
        });
    }

    // 4. Render Expense by Category Donut Chart
    function renderCategoryChart(categories, totalAmount) {
        let canvas = document.getElementById('expenseCategoryChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        $('#catTotalCenter').text(formatCompactCurrency(totalAmount));

        let labels = [];
        let data = [];
        let bgColors = [];
        let legendHtml = '';

        if (!categories || categories.length === 0) {
            labels = ['No Expenses'];
            data = [1];
            bgColors = ['#E2E8F0'];
            legendHtml = '<div class="text-muted text-center" style="font-size: 12px; margin-top: 40px;">No expense data</div>';
        } else {
            categories.forEach(function(item) {
                labels.push(item.name);
                data.push(item.amount);
                bgColors.push(item.color);

                let isSelected = (currentSelectedCategory && currentSelectedCategory == item.id);
                legendHtml += `
                    <div class="exp-cat-legend-item ${isSelected ? 'active-legend' : ''}" data-category-id="${item.id || ''}" title="Click to filter by ${item.name}">
                        <div class="exp-cat-legend-left">
                            <span class="exp-legend-dot" style="background-color: ${item.color};"></span>
                            <span class="exp-cat-name">${item.name}</span>
                        </div>
                        <span class="exp-cat-pct text-muted">${item.percentage}%</span>
                    </div>
                `;
            });
        }

        $('#catCustomLegend').html(legendHtml);

        if (expenseCategoryChartInstance) {
            expenseCategoryChartInstance.destroy();
        }

        expenseCategoryChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: bgColors,
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                let val = context.parsed;
                                return ' ' + context.label + ': ' + formatIndianCurrency(val);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0) {
                        let idx = elements[0].index;
                        if (categories && categories[idx] && categories[idx].id) {
                            let catId = categories[idx].id;
                            currentSelectedCategory = catId;
                            $('select#expense_category_id').val(catId).trigger('change.select2');
                            $('#dash_category_filter').val(catId).trigger('change.select2');
                            updateActiveFilterTags();
                            reloadTableAndDashboard();
                        }
                    }
                }
            }
        });
    }

    // 5. Render Payment Status Donut Chart
    function renderPaymentStatusChart(statusDist) {
        let canvas = document.getElementById('paymentStatusChart');
        if (!canvas) return;
        let ctx = canvas.getContext('2d');

        let paidPct = statusDist ? statusDist.paid_percent_main : 0;
        $('#paidPctCenter').text(paidPct + '%');

        if (statusDist) {
            $('#leg_paid_pct').text(statusDist.paid.percentage + '%');
            $('#leg_paid_amt').text(formatIndianCurrency(statusDist.paid.amount));

            $('#leg_due_pct').text(statusDist.pending.percentage + '%');
            $('#leg_due_amt').text(formatIndianCurrency(statusDist.pending.amount));

            $('#leg_partial_pct').text(statusDist.overdue.percentage + '%');
            $('#leg_partial_amt').text(formatIndianCurrency(statusDist.overdue.amount));
        }

        let data = [
            statusDist ? statusDist.paid.amount : 0,
            statusDist ? statusDist.pending.amount : 0,
            statusDist ? statusDist.overdue.amount : 0
        ];

        let total = data.reduce((a, b) => a + b, 0);
        let chartData = total > 0 ? data : [1];
        let chartColors = total > 0 ? ['#10B981', '#F59E0B', '#EF4444'] : ['#E2E8F0'];

        if (paymentStatusChartInstance) {
            paymentStatusChartInstance.destroy();
        }

        paymentStatusChartInstance = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Paid', 'Pending', 'Overdue'],
                datasets: [{
                    data: chartData,
                    backgroundColor: chartColors,
                    borderWidth: 2,
                    borderColor: '#FFFFFF',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 10,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                if (total === 0) return ' No transactions';
                                return ' ' + context.label + ': ' + formatIndianCurrency(context.parsed);
                            }
                        }
                    }
                },
                onClick: function(e, elements) {
                    if (elements.length > 0 && total > 0) {
                        let idx = elements[0].index;
                        let statuses = ['paid', 'due', 'partial'];
                        let status = statuses[idx];
                        currentSelectedStatus = status;
                        $('select#expense_payment_status').val(status).trigger('change.select2');
                        $('.exp-status-legend-item').removeClass('active-status');
                        $(`.exp-status-legend-item[data-status="${status}"]`).addClass('active-status');
                        updateActiveFilterTags();
                        reloadTableAndDashboard();
                    }
                }
            }
        });
    }

    // 6. Render Expense Categories Grid Cards
    function renderCategoriesGrid(categories) {
        let container = $('#expenseCategoriesGrid');
        if (!categories || categories.length === 0) {
            container.html('<div class="text-muted text-center" style="grid-column: 1/-1; padding: 20px;">No categories found</div>');
            return;
        }

        let html = '';
        categories.forEach(function(cat) {
            let isSelected = (currentSelectedCategory && currentSelectedCategory == cat.id);
            let subText = cat.subcategories_count > 0 ? 
                (cat.subcategories_count + ' subcategories') : 'Direct Category';

            html += `
                <div class="exp-category-card ${isSelected ? 'active-cat-card' : ''}" 
                     data-category-id="${cat.id}" 
                     title="Click to filter by ${cat.name}">
                    <div class="exp-cat-icon" style="background-color: ${cat.bg}; color: ${cat.color};">
                        <i class="${cat.icon}"></i>
                    </div>
                    <div class="exp-cat-info">
                        <h5 class="exp-cat-title">${cat.name}</h5>
                        <div class="exp-cat-subtext">${subText}</div>
                        <h4 class="exp-cat-amount">${formatIndianCurrency(cat.total_amount)}</h4>
                    </div>
                </div>
            `;
        });

        container.html(html);
    }

    // 7. Render Recent Expenses Table
    function renderRecentExpenses(expenses) {
        let tbody = $('#dash_recent_tbody');
        if (!expenses || expenses.length === 0) {
            tbody.html('<tr><td colspan="5" class="text-center text-muted">No recent expenses found</td></tr>');
            return;
        }

        let html = '';
        expenses.forEach(function(row) {
            let statusPillClass = 'pill-pending';
            if (row.status === 'paid') statusPillClass = 'pill-paid';
            else if (row.status === 'due') statusPillClass = 'pill-due';
            else if (row.status === 'partial') statusPillClass = 'pill-overdue';

            html += `
                <tr>
                    <td style="font-weight: 500;">${row.date}</td>
                    <td><span class="label label-default" style="border-radius: 4px; font-weight: normal;">${row.category}</span></td>
                    <td style="max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${row.description}">${row.description}</td>
                    <td style="font-weight: 700; color: #0F172A;">${formatIndianCurrency(row.amount)}</td>
                    <td><span class="exp-pill-badge ${statusPillClass}">${row.status}</span></td>
                </tr>
            `;
        });
        tbody.html(html);
    }

    // 8. Render Pending Approvals Table
    function renderPendingExpenses(expenses) {
        let tbody = $('#dash_approvals_tbody');
        if (!expenses || expenses.length === 0) {
            tbody.html('<tr><td colspan="5" class="text-center text-muted" style="padding: 18px;">No pending approvals found</td></tr>');
            return;
        }

        let html = '';
        expenses.forEach(function(row) {
            html += `
                <tr>
                    <td style="font-weight: 500;">${row.date}</td>
                    <td><i class="far fa-user text-muted" style="margin-right: 4px;"></i> ${row.requested_by}</td>
                    <td><span class="label label-default" style="border-radius: 4px; font-weight: normal;">${row.category}</span></td>
                    <td style="font-weight: 700; color: #0F172A;">${formatIndianCurrency(row.amount)}</td>
                    <td style="text-align: right; white-space: nowrap;">
                        <button type="button" class="btn btn-xs btn-exp-action btn-exp-approve btn-approve-exp" data-id="${row.id}">
                            Approve
                        </button>
                        <button type="button" class="btn btn-xs btn-exp-action btn-exp-reject btn-reject-exp" data-id="${row.id}" style="margin-left: 4px;">
                            Reject
                        </button>
                    </td>
                </tr>
            `;
        });
        tbody.html(html);
    }

    // Initial Load of Dashboard Data
    loadExpenseDashboardData();
    updateActiveFilterTags();
});
</script>
