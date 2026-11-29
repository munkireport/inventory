<?php
configAppendFile(__DIR__ . '/../config.php');
$appList = conf('apps_to_track', []);
$trackers = [];
foreach ($appList as $idx => $appItem) {
    if (is_string($appItem)) {
        $value = trim($appItem);
        if ($value === '') {
            continue;
        }
        $trackers[] = [
            'key' => 'name:' . $value,
            'label' => $value,
            'type' => 'name',
            'value' => $value,
        ];
        continue;
    }

    if (! is_array($appItem)) {
        continue;
    }

    $label = isset($appItem['label']) ? trim((string) $appItem['label']) : '';
    $name = isset($appItem['name']) ? trim((string) $appItem['name']) : '';
    $bundleid = isset($appItem['bundleid']) ? trim((string) $appItem['bundleid']) : '';

    if ($bundleid !== '') {
        $trackers[] = [
            'key' => 'bundleid:' . $bundleid,
            'label' => $label !== '' ? $label : $bundleid,
            'type' => 'bundleid',
            'value' => $bundleid,
        ];
    } elseif ($name !== '') {
        $trackers[] = [
            'key' => 'name:' . $name,
            'label' => $label !== '' ? $label : $name,
            'type' => 'name',
            'value' => $name,
        ];
    }
}
?>
<div class="col-lg-12 col-md-12">
    <div class="panel panel-default" id="app-versions-stacked-widget" data-trackers='<?php echo json_encode($trackers, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_TAG | JSON_HEX_QUOT); ?>'>
        <div class="panel-heading" data-container="body" data-i18n="[title]inventory.tooltips.app_versions_stacked">
            <h3 class="panel-title">
                <i class="fa fa-tachometer"></i>
                <span data-i18n="inventory.appversions_report"></span>
            </h3>
        </div>
        <div class="panel-body">
            <div class="form-group app-versions-filter-wrap" style="margin-bottom: 12px; max-width: 360px;">
                <div class="input-group input-group-sm app-versions-filter-group">
                    <input
                        type="text"
                        class="form-control app-versions-filter"
                        data-i18n="[placeholder]inventory.filter_placeholder"
                        aria-label="Filter app versions"
                    >
                    <span class="input-group-addon app-versions-filter-clear" style="cursor: pointer; color: #999;" title="Clear" aria-label="Clear filter">
                        <i class="fa fa-times"></i>
                    </span>
                </div>
            </div>
            <table class="table table-condensed app-versions-stacked-table" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th data-i18n="name"></th>
                        <th data-i18n="version"></th>
                        <th class="text-right"><span class="pull-right">Total</span></th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>

<script>
<?php require_once(__DIR__ . '/../js/app_versions_stacked_widget.js'); ?>
</script>
