// Global object to hold the variables
var inventoryVariables = {
  name: '',
  bundleid: '',
  version: ''
}

// Init function
var initializeInventory = function(name, version){
  // Save the variables to the global space so the filter can use them
  inventoryVariables.name = name;
  inventoryVariables.bundleid = '';
  inventoryVariables.version = version;
  if(name){
      // Set name on heading
      $('h3>span:first').text(name);

      if(version){
          // Add version to heading
          $('h3>span:first').text(name + ' ('+version+')');
      }
  }
}

var initializeInventoryBundle = function(bundleid, version){
  inventoryVariables.name = '';
  inventoryVariables.bundleid = bundleid;
  inventoryVariables.version = version;
  if(bundleid){
      $('h3>span:first').text(bundleid);
      if(version){
          $('h3>span:first').text(bundleid + ' (' + version + ')');
      }
  }
}

// Filters
var inventoryFilter = function(colNumber, d){

  // Add where array to filter the results
  d.where = [];

  var setVersionColumnSearch = function(versionPrefix){
      if(!versionPrefix){
          return;
      }

      $.each(d.columns, function(index, col){
          if (col.name === 'inventoryitem.version') {
              d.columns[index].search.value = versionPrefix + '%';
          }
      });
  };

  if(inventoryVariables.name){
      d.where.push({
          table: 'inventoryitem',
          column: 'name',
          value: inventoryVariables.name
      });

      if(inventoryVariables.version){
          setVersionColumnSearch(inventoryVariables.version);
      }
  } else if (inventoryVariables.bundleid){
      d.where.push({
          table: 'inventoryitem',
          column: 'bundleid',
          value: inventoryVariables.bundleid
      });

      if(inventoryVariables.version){
          setVersionColumnSearch(inventoryVariables.version);
      }
  }
}

// Formatters
var getNameLink = function(colNumber, row){
    var cell = $('td:eq('+colNumber+')', row);
    var appName = cell.text();
    // Query params avoid Apache 403 on %20 (spaces) in PATH.
    cell.empty().append(
      $('<a>')
          .attr('href', appUrl+'/module/inventory/items?name='+encodeURIComponent(appName))
          .text(appName)
    );
}
var getVersionLink = function(colNumber, row){
  var cell = $('td:eq('+colNumber+')', row);
  var version = cell.text();
  var appName = $('td:eq('+(colNumber-1)+')', row).find('a').first().text() || $('td:eq('+(colNumber-1)+')', row).text();
  cell.html(
    $('<a>')
        .attr('href', appUrl+'/module/inventory/items?name='+encodeURIComponent(appName)+'&version='+encodeURIComponent(version))
        .text(version)
  )
}
