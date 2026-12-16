$(document).on('appReady', function(){

    var trackers = [];
    // Compile list of apps
    $('.app-widget').each(function(){
        var tracker = {
            key: $(this).data('key'),
            label: $(this).data('label'),
            type: $(this).data('query-type'),
            value: $(this).data('query-value'),
            list: $(this).find('div.list-group')
        };

        // Query params avoid Apache 403 on %20 (spaces) in PATH.
        var detailUrl = tracker.type === 'bundleid'
            ? appUrl + '/module/inventory/itemsByBundle?bundleid=' + encodeURIComponent(tracker.value)
            : appUrl + '/module/inventory/items?name=' + encodeURIComponent(tracker.value);

        // Set tooltip
        $(this).find('div.panel-heading')
            .attr('title', i18n.t('inventory.app.versions', {app: tracker.label}))
            .tooltip();
        // Set title
        var $titleSpan = $(this).find('.panel-title span');
        $titleSpan.text(tracker.label);
        $titleSpan.after('<a href="'+detailUrl+'" class="btn btn-xs pull-right"><i class="fa fa-list"></i></a>');

        trackers.push(tracker);
    });

    if (!trackers.length) {
        return;
    }

    var renderTracker = function(tracker, data){
        tracker.list.empty();
        if (!data || !data.length) {
            return;
        }
        // Sort on version number (prefix with x to disable float comparison)
        data.sort(function(a,b){
            return mr.naturalSort('x'+b.version, 'x'+a.version);
        });

        $.each(data, function(j, d){
            var versionUrl = tracker.type === 'bundleid'
                ? appUrl + '/module/inventory/itemsByBundle?bundleid=' + encodeURIComponent(tracker.value) + '&version=' + encodeURIComponent(d.version)
                : appUrl + '/module/inventory/items?name=' + encodeURIComponent(tracker.value) + '&version=' + encodeURIComponent(d.version);

            tracker.list.append($('<a>')
                .addClass('list-group-item')
                .attr('href', versionUrl)
                .text(d.version)
                .append($('<span>')
                    .addClass('badge pull-right')
                    .text(d.count)));
        });
    };

    $(document).on('appUpdate', function(){
        // One request for all tracked apps instead of one per widget
        $.getJSON(appUrl + '/module/inventory/appVersionsBatch', {
            trackers: JSON.stringify($.map(trackers, function(tracker){
                return {
                    key: tracker.key,
                    type: tracker.type,
                    value: tracker.value
                };
            }))
        }).done(function(payload){
            $.each(trackers, function(i, tracker){
                renderTracker(tracker, (payload && payload[tracker.key]) ? payload[tracker.key] : []);
            });
        });
    }); // end appUpdate
});
