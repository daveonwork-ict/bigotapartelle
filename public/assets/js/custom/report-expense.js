$(document).on('change', '#property_id', function () {
    var property_id = $(this).val();
    commonAjax('GET', $('#getPropertyUnitsRoute').val(), getUnitsRes, getUnitsRes, { 'property_id': property_id });
});

function getUnitsRes(response) {
    var html = '<option value="">--Select Option--</option>';
    Object.entries(response.data).forEach((unit) => {
        html += '<option value="' + unit[1].id + '">' + unit[1].unit_name + '</option>';
    });
    $('#unit_id').html(html);
}

function stripHtml(data) {
    return $('<div>').html(data).text().replace(/\s+/g, ' ').trim();
}

function parseCurrencyValue(value) {
    if (typeof value === 'number') {
        return value;
    }

    var text = stripHtml(value || '0');
    var numeric = text.replace(/[^0-9.-]/g, '');
    return parseFloat(numeric) || 0;
}

function getExpenseFilterSummary() {
    var propertyText = $('#property_id').val() ? $('#property_id option:selected').text() : 'All Properties';
    var unitText = $('#unit_id').val() ? $('#unit_id option:selected').text() : 'All Units';
    var startDate = $('#start_date').val() || 'Any';
    var endDate = $('#end_date').val() || 'Any';

    return 'Filters: Property - ' + propertyText + ' | Unit - ' + unitText + ' | Date - ' + startDate + ' to ' + endDate;
}

function updateExpenseSummary(summary) {
    $('#expenseCount').text(summary.expense_count || 0);
    $('#expenseTotal').text(currencyPrice(summary.total || 0));
    $('#expenseAverage').text(currencyPrice(summary.average_amount || 0));
}

function getExpenseReportMessage() {
    var summary = (dt && dt.ajax && dt.ajax.json()) ? dt.ajax.json() : {};

    return [
        'Generated on: ' + new Date().toLocaleString(),
        getExpenseFilterSummary(),
        'Expense Entries: ' + (summary.expense_count || 0),
        'Total Expenses: ' + currencyPrice(summary.total || 0),
        'Average Expense: ' + currencyPrice(summary.average_amount || 0)
    ].join('\n');
}

$(document).on('click', '#searchBtn', function () {
    var url = $('#expenseReportRoute').val() + '?start_date=' + $('#start_date').val() + '&end_date=' + $('#end_date').val() + '&property_id=' + $('#property_id').val() + '&unit_id=' + $('#unit_id').val();
    dt.ajax.url(url).load();
});

var dt = $('#allExpenseDataTable').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    ajax: $('#expenseReportRoute').val() + '?start_date=&end_date=&property_id=&unit_id=',
    order: [1, 'desc'],
    ordering: false,
    autoWidth: false,
    lengthMenu: [
        [10, 25, 50, 100, -1],
        [10, 25, 50, 100, 'All'],
    ],
    drawCallback: function () {
        $(".dataTables_length select").addClass("form-select form-select-sm");
        var summary = this.api().ajax.json() || {};
        updateExpenseSummary(summary);
    },
    language: {
        'paginate': {
            'previous': '<span class="iconify" data-icon="icons8:angle-left"></span>',
            'next': '<span class="iconify" data-icon="icons8:angle-right"></span>'
        }
    },
    dom: '<"row"<"col-sm-4"l><"col-sm-4"B><"col-sm-4"f>>tr<"bottom"<"row"<"col-sm-6"i><"col-sm-6"p>>><"clear">',
    buttons: [
        {
            extend: 'excel',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Expenses Report',
            filename: 'expense-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getExpenseReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        },
        {
            extend: 'pdf',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Expenses Report',
            filename: 'expense-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getExpenseReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        },
        {
            extend: 'copy',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Expenses Report',
            messageTop: getExpenseReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        }
    ],
    columnDefs: [
        { className: "text-center", targets: [1, 2, 3, 4] },
        { className: "text-end", targets: [5] }
    ],
    footerCallback: function (row, data) {
        var api = this.api();
        var totalAmount = 0;

        for (var i = 0; i < data.length; i++) {
            totalAmount += parseCurrencyValue(data[i]['amount']);
        }

        var summary = api.ajax.json() || {};

        $(api.column(4).footer()).html('');
        $(api.column(5).footer()).html('All Total : ' + currencyPrice(summary.total || 0) + '<br><small>Page Total : ' + currencyPrice(totalAmount) + '</small>');

        updateExpenseSummary(summary);
    },
    columns: [
        { "data": 'DT_RowIndex', "name": 'DT_RowIndex', orderable: false, searchable: false },
        { "data": "name", "name": "expenses.name" },
        { "data": "property", "name": "properties.name" },
        { "data": "unit", "name": "property_units.unit_name" },
        { "data": "date", "name": "expenses.created_at" },
        { "data": "amount", "name": "expenses.total_amount" }
    ]
});

