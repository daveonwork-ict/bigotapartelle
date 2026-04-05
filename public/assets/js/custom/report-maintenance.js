function stripHtml(data) {
    return $('<div>').html(data).text().replace(/\s+/g, ' ').trim();
}

function getMaintenanceReportMessage() {
    var summary = (dt && dt.ajax && dt.ajax.json()) ? dt.ajax.json() : {};
    return [
        'Generated on: ' + new Date().toLocaleString(),
        'Total Requests: ' + (summary.maintenance_count || 0),
        'Completed: ' + (summary.completed_count || 0),
        'In Progress: ' + (summary.inprogress_count || 0),
        'Pending: ' + (summary.pending_count || 0)
    ].join('\n');
}

var dt = $('#maintenanceReportDataTable').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    ajax: $('#maintenanceReportRoute').val(),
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
        { extend: 'excel', className: 'theme-btn theme-button1 default-hover-btn', title: 'Maintenance Report', filename: 'maintenance-report-' + new Date().toISOString().slice(0, 10), messageTop: getMaintenanceReportMessage, exportOptions: { columns: [1, 2, 3, 4, 5], format: { body: function (data) { return stripHtml(data); } } } },
        { extend: 'pdf', className: 'theme-btn theme-button1 default-hover-btn', title: 'Maintenance Report', filename: 'maintenance-report-' + new Date().toISOString().slice(0, 10), messageTop: getMaintenanceReportMessage, exportOptions: { columns: [1, 2, 3, 4, 5], format: { body: function (data) { return stripHtml(data); } } } },
        { extend: 'copy', className: 'theme-btn theme-button1 default-hover-btn', title: 'Maintenance Report', messageTop: getMaintenanceReportMessage, exportOptions: { columns: [1, 2, 3, 4, 5], format: { body: function (data) { return stripHtml(data); } } } }
    ],
    columnDefs: [
        { className: "text-center", targets: [1, 2, 3, 4, 5] },
    ],
    columns: [
        { "data": 'DT_RowIndex', "name": 'DT_RowIndex', orderable: false, searchable: false, },
        { "data": "property_name", "name": "properties.name" },
        { "data": "unit_name", "name": "property_units.unit_name" },
        { "data": "tenant_name", "name": "users.first_name" },
        { "data": "issue_name", "name": "maintenance_issues.name" },
        { "data": "status", },
    ]
});
