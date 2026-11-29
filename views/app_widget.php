<?php if(isset($appName)):?>
    <?php $appList = [$appName]?>
<?php else:?>
    <?php configAppendFile(__DIR__ . '/../config.php')?>
    <?php $appList = conf('apps_to_track', [])?>
<?php endif?>

<?php
$trackers = [];
foreach ($appList as $appItem) {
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

<?php foreach($trackers as $tracker):?>
<div class="col-lg-4 col-md-6">
    <div class="panel panel-default app-widget"
         data-key="<?php echo htmlspecialchars($tracker['key'], ENT_QUOTES, 'UTF-8');?>"
         data-label="<?php echo htmlspecialchars($tracker['label'], ENT_QUOTES, 'UTF-8');?>"
         data-query-type="<?php echo htmlspecialchars($tracker['type'], ENT_QUOTES, 'UTF-8');?>"
         data-query-value="<?php echo htmlspecialchars($tracker['value'], ENT_QUOTES, 'UTF-8');?>">
		<div class="panel-heading" data-container="body" data-i18n="[title]inventory.tooltips.app_versions">
            <h3 class="panel-title"><i class="fa fa-tachometer"></i> <span></span></h3>
        </div>
        <div class="list-group scroll-box"></div>
    </div><!-- /panel -->
</div><!-- /col -->
<?php endforeach?>

<script>
<?php require_once(__DIR__ . '/../js/app_widget.js'); ?>
</script>
