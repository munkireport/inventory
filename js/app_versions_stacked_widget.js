$(document).on('appReady', function () {
    var widget = $('#app-versions-stacked-widget');
    if (!widget.length) {
        return;
    }

    var trackers = widget.data('trackers') || [];
    trackers = trackers.slice(0).sort(function (a, b) {
        return (a.label || '').localeCompare((b.label || ''), undefined, { sensitivity: 'base' });
    });
    var tbody = widget.find('tbody');
    var filterInput = widget.find('.app-versions-filter');
    var filterClearButton = widget.find('.app-versions-filter-clear');

    // Seed filter from #hash (same pattern as listings)
    var hashFilter = window.location.hash.substring(1);
    if (hashFilter) {
        try {
            filterInput.val(decodeURIComponent(hashFilter));
        } catch (err) {
            filterInput.val(hashFilter);
        }
    }

    var segmentClasses = [
        'progress-bar-success',
        'progress-bar-info',
        'progress-bar-warning',
        'progress-bar-danger'
    ];
    var maxVisibleVersions = 10;
    var topVersionCount = 9;
    // First appUpdate shows a loading row; later ones (60s autoupdate) update in place.
    var hasRendered = false;
    var $headingRefresh = null;

    var formatPercent = function (value) {
        return (Math.round(value * 10) / 10).toFixed(1);
    };

    var setRefreshing = function (refreshing) {
        if (!$headingRefresh) {
            $headingRefresh = $('<i>')
                .addClass('fa fa-refresh fa-spin pull-right text-muted')
                .css({ 'margin-top': '3px', 'font-size': '12px' })
                .attr('aria-hidden', 'true')
                .hide();
            widget.find('.panel-heading .panel-title').append($headingRefresh);
        }
        $headingRefresh.toggle(!!refreshing);
    };

    var hideBarTooltips = function () {
        tbody.find('.progress-bar').each(function () {
            var $bar = $(this);
            if ($bar.data('bs.tooltip')) {
                $bar.tooltip('hide');
            }
        });
        // Safety net: container:'body' tooltips can orphan when triggers hide/leave.
        $('body > .tooltip').remove();
    };

    var destroyBarTooltips = function () {
        tbody.find('.progress-bar').each(function () {
            var $bar = $(this);
            if ($bar.data('bs.tooltip')) {
                $bar.tooltip('destroy');
            }
        });
        $('body > .tooltip').remove();
    };

    var applyRowFilter = function () {
        var needle = $.trim((filterInput.val() || '').toLowerCase());
        hideBarTooltips();

        tbody.find('tr').each(function () {
            var row = $(this);
            if (!needle) {
                row.show();
                return;
            }

            var appText = $.trim(row.find('td:first').text()).toLowerCase();
            row.toggle(appText.indexOf(needle) !== -1);
        });
    };

    var getDataForTracker = function (payload, trackerKey) {
        if (!payload || !payload[trackerKey]) {
            return [];
        }

        return $.map(payload[trackerKey], function (item) {
            return {
                version: item.version || '',
                count: parseInt(item.count, 10) || 0
            };
        });
    };

    var sortByVersionDescending = function (rows) {
        return rows.sort(function (a, b) {
            return mr.naturalSort('x' + b.version, 'x' + a.version);
        });
    };

    var buildSegments = function (tracker, rows, totalCount) {
        if (!rows.length || totalCount === 0) {
            return $('<span>').text('—');
        }

        var segments = $('<div>').addClass('progress').css('margin-bottom', 0);
        var sortedRows = sortByVersionDescending(rows.slice(0));

        if (rows.length > maxVisibleVersions) {
            var byCountRows = rows.slice(0).sort(function (a, b) {
                return b.count - a.count;
            });
            var visibleRows = byCountRows.slice(0, topVersionCount);
            var visibleLookup = {};
            var otherCount = 0;

            $.each(visibleRows, function (idx, row) {
                visibleLookup[row.version] = true;
            });

            $.each(rows, function (idx, row) {
                if (!visibleLookup[row.version]) {
                    otherCount += row.count;
                }
            });

            sortedRows = sortByVersionDescending(visibleRows);

            if (otherCount > 0) {
                sortedRows.push({
                    version: i18n.t('inventory.other'),
                    count: otherCount,
                    isOther: true
                });
            }
        }

        $.each(sortedRows, function (idx, row) {
            if (row.count < 1) {
                return;
            }

            var percent = (row.count / totalCount) * 100;
            var label = row.version || i18n.t('unknown');
            var title = label + ': ' + row.count + ' (' + formatPercent(percent) + '%)';
            var href;

            // Query params avoid Apache 403 on %20 (spaces) in PATH.
            if (tracker.type === 'bundleid') {
                href = appUrl + '/module/inventory/itemsByBundle?bundleid=' + encodeURIComponent(tracker.value);
            } else {
                href = appUrl + '/module/inventory/items?name=' + encodeURIComponent(tracker.value);
            }
            if (!row.isOther) {
                href += '&version=' + encodeURIComponent(row.version);
            }

            var bar = $('<a>')
                .addClass('progress-bar ' + segmentClasses[idx % segmentClasses.length])
                .attr('href', href)
                .attr('title', title)
                .css('width', percent + '%');

            if (percent >= 8) {
                bar.text(label);
            }

            segments.append(bar);
        });

        segments.find('[title]').tooltip({
            container: 'body',
            trigger: 'hover',
            animation: false
        }).on('click mouseleave', function () {
            $(this).tooltip('hide');
        });
        return segments;
    };

    var renderRows = function (payload) {
        destroyBarTooltips();
        tbody.empty();

        $.each(trackers, function (idx, tracker) {
            var rows = getDataForTracker(payload, tracker.key);
            var totalCount = 0;
            $.each(rows, function (_, row) {
                totalCount += row.count;
            });

            // Skip trackers that currently have no matching installs.
            if (totalCount === 0) {
                return;
            }

            var appLabel = tracker.label || tracker.value;
            var appLink = $('<a>')
                .attr('href', tracker.type === 'bundleid'
                    ? appUrl + '/module/inventory/itemsByBundle?bundleid=' + encodeURIComponent(tracker.value)
                    : appUrl + '/module/inventory/items?name=' + encodeURIComponent(tracker.value))
                .text(appLabel);

            var row = $('<tr>')
                .append($('<td>').append(appLink))
                .append($('<td>').append(buildSegments(tracker, rows, totalCount)))
                .append($('<td>').addClass('text-right').text(totalCount || '—'));

            tbody.append(row);
        });

        applyRowFilter();
    };

    var setFilterEnabled = function (enabled) {
        filterInput.prop('disabled', !enabled);
        filterClearButton.css('pointer-events', enabled ? '' : 'none');
    };

    var showLoading = function () {
        destroyBarTooltips();
        setFilterEnabled(false);
        tbody.empty().append(
            $('<tr>').append(
                $('<td>')
                    .attr('colspan', 3)
                    .addClass('text-center text-muted')
                    .append($('<i>').addClass('fa fa-spinner fa-spin'))
                    .append(' ')
                    .append(document.createTextNode(i18n.t('loading')))
            )
        );
    };

    var showLoadError = function () {
        destroyBarTooltips();
        setFilterEnabled(true);
        tbody.empty().append(
            $('<tr>').append(
                $('<td>')
                    .attr('colspan', 3)
                    .addClass('text-center text-danger')
                    .text(i18n.t('errors.loading', { error: i18n.t('failed') }))
            )
        );
    };

    filterInput.on('input', applyRowFilter);
    filterClearButton.on('click', function () {
        filterInput.val('');
        applyRowFilter();
        filterInput.focus();
    });

    $(document).on('appUpdate', function () {
        if (!trackers.length) {
            setFilterEnabled(true);
            setRefreshing(false);
            hasRendered = true;
            tbody.empty().append(
                $('<tr>')
                    .append($('<td colspan="3">').text(i18n.t('inventory.no_apps_tracked')))
            );
            return;
        }

        // Full spinner only on first load; keep current rows during 60s refreshes.
        if (!hasRendered) {
            showLoading();
        } else {
            setRefreshing(true);
        }

        $.getJSON(appUrl + '/module/inventory/appVersionsBatch', {
            trackers: JSON.stringify(trackers)
        }).done(function (payload) {
            setFilterEnabled(true);
            renderRows(payload || {});
            hasRendered = true;
        }).fail(function () {
            // Keep existing rows on a background refresh failure.
            if (!hasRendered) {
                showLoadError();
            }
        }).always(function () {
            setRefreshing(false);
        });
    });
});
