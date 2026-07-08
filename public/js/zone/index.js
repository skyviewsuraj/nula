"use strict";

$(function () {
    var table = $('#maintable').DataTable({
        processing: true,
        serverSide: true,
        ajax: {
            url: $('#maintable').data('url'),
            type: 'GET',
        },
        columns: [
            { data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false },
            { data: 'name', name: 'name' },
            { data: 'delivery_boys_count', name: 'delivery_boys_count', searchable: false },
            { data: 'is_active', name: 'is_active' },
            { data: 'created_at', name: 'created_at' },
            { data: 'action', name: 'action', orderable: false, searchable: false }
        ],
        order: [[4, 'desc']], // Sort by created_at descending
        language: {
            search: "Search:",
            lengthMenu: "Show _MENU_ entries",
            info: "Showing _START_ to _END_ of _TOTAL_ entries",
            infoEmpty: "No entries found",
            infoFiltered: "(filtered from _MAX_ total entries)",
            zeroRecords: "No matching records found"
        },
        pageLength: 10,
        responsive: true,
        autoWidth: false,
        columnDefs: [
            { targets: 0, width: '5%' },
            { targets: 1, width: '25%' },
            { targets: 2, width: '15%' },
            { targets: 3, width: '15%' },
            { targets: 4, width: '20%' },
            { targets: 5, width: '20%', orderable: false }
        ]
    });
});