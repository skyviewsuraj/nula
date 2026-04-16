/**
 *
 * You can write your JS code here, DO NOT touch the default style file
 * because it will make it harder for you to update.
 *
 */

"use strict";

load_data();

$('#date-search').on('click', function () {
    let status    = $('#status').val();
    let requested = $('#requested').val();
    $('#maintable').DataTable().destroy();
    load_data(status, requested);
});

$('#refresh').on('click', function () {
    $('#status').val('');
    $('#requested').val('');
    $('#maintable').DataTable().destroy();
    load_data();
});

function load_data(status = '', requested = '') {
    var table = $('#maintable').DataTable({
        processing : true,
        serverSide : true,
        ajax : {
            url : $('#maintable').attr('data-url'),
            data : {'status' : status, 'requested' : requested}
        },
        columns: [
            { data: 'product_name', name: 'product_name' },
            { data: 'price', name: 'price' },
            { data: 'unit', name: 'unit' },
            { data: 'quantity', name: 'quantity' },
            { data: 'description', name: 'description' },
            { data: 'status', name: 'status' },
            { data: 'action', name: 'action' },
        ],
        "ordering" : false
    });

    // let hidecolumn = $('#maintable').data('hidecolumn');
    // if(!hidecolumn) {
    //     table.column( 5 ).visible( false );
    // }
}

function changeStatus(e) {
    var row_id   = $(e).data("id");
    var url=$('.status-toggle').attr('data-url');
    var indexUrl=$('.status-toggle').attr('data-indexUrl');
    $.ajax({
        type:'POST',
        url:url,
        data:{'id':row_id},
        success:function(response){
            iziToast.success({
                title: 'Success',
                message: 'Status Change successfully.',
                position: 'topRight'
            });
            window.location.href=indexUrl;
        }
    });
}