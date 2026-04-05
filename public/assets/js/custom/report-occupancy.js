function stripHtml(data) {
    return $('<div>').html(data).text().replace(/\s+/g, ' ').trim();
}

function getOccupancyReportMessage() {
    var summary = (dt && dt.ajax && dt.ajax.json()) ? dt.ajax.json() : {};
    return [
        'Generated on: ' + new Date().toLocaleString(),
        'Properties: ' + (summary.property_count || 0),
        'Total Units: ' + (summary.total_units || 0),
        'Available Units: ' + (summary.available_units || 0),
        'Occupied Units: ' + (summary.occupied_units || 0)
    ].join('\n');
}

var dt = $('#occupancyReportDataTable').DataTable({
    processing: true,
    serverSide: true,
    responsive: true,
    ajax: $('#occupancyReportRoute').val(),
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
    dom: '<"row"<"col-sm-4"l><"col-sm-4"B><"col-sm-4"f>>tr<"bottom"<"row"<"col-sm-6"i><"col-sm-6"p>>><"clear">',
    buttons: [
        { extend: 'excel', className: 'theme-btn theme-button1 default-hover-btn', title: 'Occupancy Report', filename: 'occupancy-report-' + new Date().toISOString().slice(0, 10), messageTop: getOccupancyReportMessage, exportOptions: { columns: [1, 2, 3, 4], format: { body: function (data) { return stripHtml(data); } } } },
        { extend: 'pdf', className: 'theme-btn theme-button1 default-hover-btn', title: 'Occupancy Report', filename: 'occupancy-report-' + new Date().toISOString().slice(0, 10), messageTop: getOccupancyReportMessage, exportOptions: { columns: [1, 2, 3, 4], format: { body: function (data) { return stripHtml(data); } } } },
        { extend: 'copy', className: 'theme-btn theme-button1 default-hover-btn', title: 'Occupancy Report', messageTop: getOccupancyReportMessage, exportOptions: { columns: [1, 2, 3, 4], format: { body: function (data) { return stripHtml(data); } } } }
    ],
    columnDefs: [
        { className: "text-center", targets: [1, 2, 3] },
        { className: "text-end", targets: [4] }
    ],
    columns: [
        { "data": 'DT_RowIndex', "name": 'DT_RowIndex', orderable: false, searchable: false, },
        { "data": "property_name", "name": "properties.name" },
        { "data": "address" },
        { "data": "unit" },
        { "data": "available" },
        // { "data": "turn_over" },
    ]
});
