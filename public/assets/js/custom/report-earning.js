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

function getEarningFilterSummary() {
    var propertyText = $('#property_id').val() ? $('#property_id option:selected').text() : 'All Properties';
    var unitText = $('#unit_id').val() ? $('#unit_id option:selected').text() : 'All Units';
    var invoiceTypeText = $('#invoice_type').val() ? $('#invoice_type option:selected').text() : 'All Invoice Types';
    var startDate = $('#start_date').val() || 'Any';
    var endDate = $('#end_date').val() || 'Any';

    return 'Filters: Property - ' + propertyText + ' | Unit - ' + unitText + ' | Invoice Type - ' + invoiceTypeText + ' | Date - ' + startDate + ' to ' + endDate;
}

function updateEarningSummary(summary) {
    $('#earningInvoiceCount').text(summary.invoice_count || 0);
    $('#earningGrossTotal').text(currencyPrice(summary.total || 0));
    $('#earningTaxTotal').text(currencyPrice(summary.tax_amount || 0));
    $('#earningNetTotal').text(currencyPrice(summary.net_total || 0));
}

function getEarningReportMessage() {
    var summary = (dt && dt.ajax && dt.ajax.json()) ? dt.ajax.json() : {};

    return [
        'Generated on: ' + new Date().toLocaleString(),
        getEarningFilterSummary(),
        'Paid Invoices: ' + (summary.invoice_count || 0),
        'Gross Earnings: ' + currencyPrice(summary.total || 0),
        'Tax Collected: ' + currencyPrice(summary.tax_amount || 0),
        'Net Earnings: ' + currencyPrice(summary.net_total || 0)
    ].join('\n');
}

$(document).on('click', '#searchBtn', function () {
    var url = $('#earningReportRoute').val()
        + '?start_date=' + $('#start_date').val()
        + '&end_date=' + $('#end_date').val()
        + '&property_id=' + $('#property_id').val()
        + '&unit_id=' + $('#unit_id').val()
        + '&invoice_type=' + $('#invoice_type').val();
    dt.ajax.url(url).load();
});

var dt = $('#allReportEarningDataTable').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    ajax: $('#earningReportRoute').val() + '?start_date=&end_date=&property_id=&unit_id=&invoice_type=',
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
        updateEarningSummary(summary);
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
            title: 'Earning Report',
            filename: 'earning-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getEarningReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6, 7, 8],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        },
        {
            extend: 'pdf',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Earning Report',
            filename: 'earning-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getEarningReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6, 7, 8],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        },
        {
            extend: 'copy',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Earning Report',
            messageTop: getEarningReportMessage,
            footer: true,
            exportOptions: {
                columns: [1, 2, 3, 4, 5, 6, 7, 8],
                format: {
                    body: function (data) { return stripHtml(data); },
                    footer: function (data) { return stripHtml(data); }
                }
            }
        }
    ],
    columnDefs: [
        { className: "text-center", targets: [1, 2, 3, 4, 5, 6, 7] },
        { className: "text-end", targets: [8] }
    ],
    footerCallback: function (row, data) {
        var api = this.api();
        var summary = api.ajax.json() || {};
        var totalTaxAmount = 0;
        var totalAmount = 0;

        for (var i = 0; i < data.length; i++) {
            totalTaxAmount += parseCurrencyValue(data[i]['tax_amount']);
            totalAmount += parseCurrencyValue(data[i]['amount']);
        }

        var allTotalText = $('#allTotal').val();
        var pageTotalText = $('#pageTotal').val();

        $(api.column(7).footer()).html(allTotalText + ' : ' + currencyPrice(summary.tax_amount || 0) + '<br><small>' + pageTotalText + ' : ' + currencyPrice(totalTaxAmount) + '</small>');
        $(api.column(8).footer()).html(allTotalText + ' : ' + currencyPrice(summary.total || 0) + '<br><small>' + pageTotalText + ' : ' + currencyPrice(totalAmount) + '</small>');

        updateEarningSummary(summary);
    },
    columns: [
        { "data": 'DT_RowIndex', "name": 'DT_RowIndex', orderable: false, searchable: false },
        { "data": "invoice", "name": "invoices.invoice_no" },
        { "data": "invoice_type", "name": "invoice_type_summary.invoice_type_names", searchable: false },
        { "data": "property", "name": "properties.name" },
        { "data": "unit", "name": "property_units.unit_name" },
        { "data": "date", "name": "orders.created_at" },
        { "data": "gateway", "name": "gateways.title" },
        { "data": "tax_amount", "name": "invoices.tax_amount" },
        { "data": "amount", "name": "invoices.amount" }
    ]
});

