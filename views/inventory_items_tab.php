<div id="inventory-tab"></div>
<h2 data-i18n="inventory.inventory_items"></h2>
<table class="inventory table table-striped table-bordered">
  <thead>
    <tr>
      <th data-i18n="name"></th>
      <th data-i18n="version"></th>
      <th data-i18n="bundle_id"></th>
      <th data-i18n="path"></th>
    </tr>
  </thead>
  <tbody></tbody>
</table>

<script>
$(document).on('appReady', function(){
  $.getJSON(appUrl + '/module/inventory/get_data/' + serialNumber, function(data){
    // Initialize datatables from JSON (avoids per-row DOM appends)
    $('.inventory').DataTable({
      data: data || [],
      deferRender: true,
      order: [[1, 'asc']],
      autoWidth: false,
      columnDefs: [{
        targets: '_all',
        render: $.fn.dataTable.render.text()
      }],
      columns: [
        { data: 'name' },
        { data: 'version' },
        { data: 'bundleid' },
        { data: 'path' }
      ],
      drawCallback: function(oSettings) {
        $('#inventory-cnt').html(oSettings.fnRecordsTotal());
      }
    });
  });
});
</script>
