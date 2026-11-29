<?php

use munkireport\lib\Listing;

class Inventory_controller extends Module_controller
{
    private $maxTrackers = 100;
    private $maxTrackerFieldLength = 255;

    // Require authentication
    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__) .'/';
        $this->view_path = $this->module_path . 'views/';
        $this->modules = getMrModuleObj()->loadInfo();

    }

    public function index()
    {
        echo "You've loaded the inventory module!";
    }

    public function get_data($serial_number = '')
    {
        // Protect this handler
        if (! $this->authorized()) {
            redirect('auth/login');
        }

        $out = Inventory_model::select('name', 'version', 'bundleid', 'path')
            ->where('inventoryitem.serial_number', $serial_number)
            ->filter()
            ->get();
        
        $obj = new View();
        $obj->view('json', array('msg' => $out));
    }
    
    /**
    * Get versions and count from an application
    *
    * @param string $app Appname
    **/
    public function appVersions($app = '')
    {
        // Protect this handler
        if (! $this->authorized()) {
            redirect('auth/login');
        }
        $app = rawurldecode($app);

        // Keep upstream behavior: allow wildcard matching for explicit _ or % patterns.
        if (preg_match('/[_%]/', $app)) {
            $comparator = 'like';
        } else {
            $comparator = '=';
        }

        $out = Inventory_model::selectRaw('version, COUNT(*) AS count')
            ->where('name', $comparator, $app)
            ->filter()
            ->groupBy('version')
            ->orderBy('version', 'desc')
            ->get();

        $obj = new View();
        $obj->view('json', array('msg' => $out));
    }

    /**
     * Batch version counts for multiple apps (App Versions report / widgets)
     *
     * GET apps[]=Safari&apps[]=Firefox  or  apps=Safari,Firefox
     **/
    public function appVersionsBatch()
    {
        if (! $this->authorized()) {
            redirect('auth/login');
        }

        // Support structured tracker objects for exact name or bundleid matching.
        if (isset($_GET['trackers'])) {
            $decoded = json_decode((string) $_GET['trackers'], true);
            if (! is_array($decoded)) {
                jsonView(['error' => 'Invalid trackers payload'], 400);
                return;
            }

            $error = null;
            $trackers = $this->normalizeTrackers($decoded, $error);
            if ($error !== null) {
                jsonView(['error' => $error], 400);
                return;
            }

            jsonView($this->getVersionCountsByTrackers($trackers));
            return;
        }

        $apps = [];
        if (isset($_GET['apps'])) {
            if (is_array($_GET['apps'])) {
                $apps = $_GET['apps'];
            } else {
                $apps = explode(',', (string) $_GET['apps']);
            }
        }

        $apps = array_values(array_unique(array_filter(array_map(function ($app) {
            $value = trim(rawurldecode((string) $app));
            return substr($value, 0, $this->maxTrackerFieldLength);
        }, $apps), function ($app) {
            return $app !== '';
        })));

        if (count($apps) > $this->maxTrackers) {
            jsonView(['error' => 'Too many apps requested'], 400);
            return;
        }

        $out = [];
        foreach ($apps as $app) {
            $out[$app] = [];
        }

        if (! $apps) {
            jsonView($out);
            return;
        }

        $lookup = [];
        foreach ($apps as $app) {
            $lookup[strtolower($app)] = $app;
        }

        $rows = Inventory_model::selectRaw('name, version, COUNT(*) AS count')
            ->whereIn('name', $apps)
            ->filter()
            ->groupBy('name', 'version')
            ->orderBy('version', 'desc')
            ->get();

        foreach ($rows as $row) {
            $key = $lookup[strtolower($row->name)] ?? null;
            if ($key === null) {
                continue;
            }
            $out[$key][] = [
                'version' => $row->version,
                'count' => $row->count,
            ];
        }

        jsonView($out);
    }

    /**
     * Build version counts for structured trackers:
     * [
     *   { key: "name:Slack", type: "name", value: "Slack" },
     *   { key: "bundleid:com.anthropic.claude", type: "bundleid", value: "com.anthropic.claude" }
     * ]
     *
     * @param array $trackers
     * @return array
     */
    private function getVersionCountsByTrackers(array $trackers)
    {
        $out = [];
        $nameLookup = [];
        $bundleIdLookup = [];
        $nameValues = [];
        $bundleIdValues = [];

        foreach ($trackers as $tracker) {
            if (! is_array($tracker)) {
                continue;
            }

            $key = isset($tracker['key']) ? trim((string) $tracker['key']) : '';
            $type = isset($tracker['type']) ? trim((string) $tracker['type']) : 'name';
            $value = isset($tracker['value']) ? trim((string) $tracker['value']) : '';

            if ($key === '' || $value === '') {
                continue;
            }

            $out[$key] = [];

            if ($type === 'bundleid') {
                $norm = strtolower($value);
                $bundleIdValues[$norm] = $value;
                $bundleIdLookup[$norm][] = $key;
            } else {
                $norm = strtolower($value);
                $nameValues[$norm] = $value;
                $nameLookup[$norm][] = $key;
            }
        }

        if ($nameValues) {
            $rows = Inventory_model::selectRaw('name, version, COUNT(*) AS count')
                ->whereIn('name', array_values($nameValues))
                ->filter()
                ->groupBy('name', 'version')
                ->orderBy('version', 'desc')
                ->get();

            foreach ($rows as $row) {
                $norm = strtolower((string) $row->name);
                if (! isset($nameLookup[$norm])) {
                    continue;
                }
                foreach ($nameLookup[$norm] as $key) {
                    $out[$key][] = [
                        'version' => $row->version,
                        'count' => $row->count,
                    ];
                }
            }
        }

        if ($bundleIdValues) {
            $rows = Inventory_model::selectRaw('bundleid, version, COUNT(*) AS count')
                ->whereIn('bundleid', array_values($bundleIdValues))
                ->filter()
                ->groupBy('bundleid', 'version')
                ->orderBy('version', 'desc')
                ->get();

            foreach ($rows as $row) {
                $norm = strtolower((string) $row->bundleid);
                if (! isset($bundleIdLookup[$norm])) {
                    continue;
                }
                foreach ($bundleIdLookup[$norm] as $key) {
                    $out[$key][] = [
                        'version' => $row->version,
                        'count' => $row->count,
                    ];
                }
            }
        }

        return $out;
    }

    /**
     * Validate and normalize trackers payload.
     *
     * @param array $trackers
     * @param string|null $error
     * @return array
     */
    private function normalizeTrackers(array $trackers, &$error = null)
    {
        $error = null;
        if (count($trackers) > $this->maxTrackers) {
            $error = 'Too many trackers requested';
            return [];
        }

        $out = [];
        foreach ($trackers as $tracker) {
            if (! is_array($tracker)) {
                $error = 'Invalid tracker format';
                return [];
            }

            $key = isset($tracker['key']) ? trim((string) $tracker['key']) : '';
            $type = isset($tracker['type']) ? trim((string) $tracker['type']) : '';
            $value = isset($tracker['value']) ? trim((string) $tracker['value']) : '';

            if ($key === '' || $type === '' || $value === '') {
                $error = 'Tracker key, type and value are required';
                return [];
            }

            if ($type !== 'name' && $type !== 'bundleid') {
                $error = 'Invalid tracker type';
                return [];
            }

            if (
                strlen($key) > $this->maxTrackerFieldLength
                || strlen($type) > $this->maxTrackerFieldLength
                || strlen($value) > $this->maxTrackerFieldLength
            ) {
                $error = 'Tracker field too long';
                return [];
            }

            $out[] = [
                'key' => $key,
                'type' => $type,
                'value' => $value,
            ];
        }

        return $out;
    }

    public function items($name = '', $version = '')
    {
        $data['page'] = 'clients';
        $name = rawurldecode($name);
        $version = rawurldecode($version);

        // Some route setups may pass query data in the first segment.
        if (strpos($name, '?') !== false) {
            list($namePath, $nameQuery) = explode('?', $name, 2);
            $name = $namePath;
            parse_str($nameQuery, $queryParts);
            if ($name === '' && isset($queryParts['name'])) {
                $name = (string) $queryParts['name'];
            }
            if ($version === '' && isset($queryParts['version'])) {
                $version = (string) $queryParts['version'];
            }
        }

        // Prefer query params: some Apache configs 403 on %20 in PATH.
        if ($name === '' && isset($_GET['name'])) {
            $name = (string) $_GET['name'];
        }
        if ($version === '' && isset($_GET['version'])) {
            $version = (string) $_GET['version'];
        }
        $data['js_init'] = 'initializeInventory(' . json_encode($name) . ', ' . json_encode($version) . ')';

        $listing = new Listing($this->modules->getListing('inventory', 'inventory_detail'));
        $listing->render($data);
    }

    /**
     * Show listing filtered by exact bundleid, optional version.
     *
     * @param string $bundleid
     * @param string $version
     * @return void
     */
    public function itemsByBundle($bundleid = '', $version = '')
    {
        $data['page'] = 'clients';
        $bundleid = rawurldecode($bundleid);
        $version = rawurldecode($version);

        // Some route setups may pass query data in the first segment.
        if (strpos($bundleid, '?') !== false) {
            list($bundlePath, $bundleQuery) = explode('?', $bundleid, 2);
            $bundleid = $bundlePath;
            parse_str($bundleQuery, $queryParts);
            if ($bundleid === '' && isset($queryParts['bundleid'])) {
                $bundleid = (string) $queryParts['bundleid'];
            }
            if ($version === '' && isset($queryParts['version'])) {
                $version = (string) $queryParts['version'];
            }
        }

        // Prefer query params: some Apache configs 403 on %20 in PATH.
        if ($bundleid === '' && isset($_GET['bundleid'])) {
            $bundleid = (string) $_GET['bundleid'];
        }
        if ($version === '' && isset($_GET['version'])) {
            $version = (string) $_GET['version'];
        }
        $data['js_init'] = 'initializeInventoryBundle(' . json_encode($bundleid) . ', ' . json_encode($version) . ')';

        $listing = new Listing($this->modules->getListing('inventory', 'inventory_detail'));
        $listing->render($data);
    }
}
