<?php

$apps_to_track = env('APPS_TO_TRACK', ['Safari']);
$inventory_yaml_path = APP_ROOT . '/local/module_configs/inventory.yml';

$normalize_apps_to_track = function ($apps) {
    if (is_string($apps)) {
        $apps = explode(',', $apps);
    }

    if (! is_array($apps)) {
        return [];
    }

    $normalized = [];
    foreach ($apps as $app) {
        if (is_string($app)) {
            $value = trim($app);
            if ($value !== '') {
                $normalized[] = $value;
            }
            continue;
        }

        if (! is_array($app)) {
            continue;
        }

        $label = isset($app['label']) && is_string($app['label']) ? trim($app['label']) : '';
        $name = isset($app['name']) && is_string($app['name']) ? trim($app['name']) : '';
        $bundleid = isset($app['bundleid']) && is_string($app['bundleid']) ? trim($app['bundleid']) : '';

        if ($name === '' && $bundleid === '') {
            continue;
        }

        $item = [];
        if ($label !== '') {
            $item['label'] = $label;
        }
        if ($name !== '') {
            $item['name'] = $name;
        }
        if ($bundleid !== '') {
            $item['bundleid'] = $bundleid;
        }

        $normalized[] = $item;
    }

    return $normalized;
};

// Allow overriding APPS_TO_TRACK via local/module_configs/inventory.yml
if (file_exists($inventory_yaml_path) && class_exists('\Symfony\Component\Yaml\Yaml')) {
    try {
        $inventory_yaml = \Symfony\Component\Yaml\Yaml::parseFile($inventory_yaml_path);
        if (is_array($inventory_yaml) && array_key_exists('apps_to_track', $inventory_yaml)) {
            $apps_to_track = $normalize_apps_to_track($inventory_yaml['apps_to_track']);
        }
    } catch (\Throwable $e) {
        // Ignore YAML parse errors and keep env/default configuration.
    }
}

$apps_to_track = $normalize_apps_to_track($apps_to_track);

return [
  'bundleid_ignorelist' => env('BUNDLEID_IGNORELIST', [
        'com.parallels.winapp.*',
        'com.vmware.proxyApp.*',
        'com.apple.print.PrinterProxy',
        'com.google.Chrome.app.*',
  ]),
  'bundlepath_ignorelist' => env('BUNDLEPATH_IGNORELIST', [
        '/System/Library/.*',
        '/System/Applications/.*',
        '.*/Library/AutoPkg.*',
        '/.DocumentRevisions-V100/.*',
        '/Library/Application Support/Adobe/Uninstall/.*',
        '.*/Library/Application Support/Google/Chrome/Default/Web Applications/.*',
        '.*/Library/Application Support/Firefox/Profiles/.*.default/storage/default/.*',
  ]),
'apps_to_track' => $apps_to_track,
];
