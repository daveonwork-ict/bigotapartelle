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

function getTenantReportMessage() {
    var summary = (dt && dt.ajax && dt.ajax.json()) ? dt.ajax.json() : {};

    return [
        'Generated on: ' + new Date().toLocaleString(),
        'Total Tenants: ' + (summary.tenant_count || 0),
        'Active Tenants: ' + (summary.active_count || 0),
        'Total Paid: ' + currencyPrice(summary.paid_total || 0),
        'Total Due: ' + currencyPrice(summary.due_total || 0)
    ].join('\n');
}

var dt = $('#tenantReportDataTable').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    ajax: $('#tenantReportRoute').val(),
    order: [1, 'desc'],
    ordering: false,
    autoWidth: false,
    lengthMenu: [
        [10, 25, 50, 100, -1],
        [10, 25, 50, 100, 'All'],
    ],
    drawCallback: function () {
        $(".dataTables_length select").addClass("form-select form-select-sm");
    },
    language: {
        'paginate':
        {
            'previous': '<span class="iconify" data-icon="icons8:angle-left"></span>',
            'next': '<span class="iconify" data-icon="icons8:angle-right"></span>'
        }
    },
    dom: '<"row"<"col-xxl-4 col-xl-3 col-md-6"l><"col-xxl-4 col-xl-5 col-md-6"B><"col-xl-4 tenantReportDataTable-search"f>>tr<"bottom"<"row"<"col-sm-6"i><"col-sm-6"p>>><"clear">',
    buttons: [
        {
            extend: 'excel',
            className: 'theme-btn theme-button1 default-hover-btn',
            title: 'Tenant Report',
            filename: 'tenant-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getTenantReportMessage,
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
            title: 'Tenant Report',
            filename: 'tenant-report-' + new Date().toISOString().slice(0, 10),
            messageTop: getTenantReportMessage,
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
            title: 'Tenant Report',
            messageTop: getTenantReportMessage,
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
        { className: "text-center", targets: [1, 2, 3, 4, 5, 8] },
        { className: "text-end", targets: [6, 7] },
    ],
    footerCallback: function (row, data) {
        var api = this.api();
        var summary = api.ajax.json() || {};
        var pagePaid = 0;
        var pageDue = 0;

        for (var i = 0; i < data.length; i++) {
            pagePaid += parseCurrencyValue(data[i]['paid']);
            pageDue += parseCurrencyValue(data[i]['due']);
        }

        var allTotalText = $('#allTotal').val();
        var pageTotalText = $('#pageTotal').val();

        $(api.column(6).footer()).html(allTotalText + ' : ' + currencyPrice(summary.paid_total || 0) + '<br><small>' + pageTotalText + ' : ' + currencyPrice(pagePaid) + '</small>');
        $(api.column(7).footer()).html(allTotalText + ' : ' + currencyPrice(summary.due_total || 0) + '<br><small>' + pageTotalText + ' : ' + currencyPrice(pageDue) + '</small>');
        $(api.column(8).footer()).html('Active: ' + (summary.active_count || 0));
    },
    columns: [
        { "data": 'DT_RowIndex', "name": 'DT_RowIndex', orderable: false, searchable: false },
        { "data": "name", "name": "users.first_name" },
        { "data": "email", "name": "users.email" },
        { "data": "contact", "name": "users.contact_number" },
        { "data": "property", "name": "properties.name" },
        { "data": "unit", "name": "property_units.unit_name" },
        { "data": "paid" },
        { "data": "due" },
        { "data": "status" }
    ]
});
