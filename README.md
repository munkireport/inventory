Inventory module
================

Gathers inventory information found in `/Library/Managed Installs/ApplicationInventory.plist`

## Table Schema

The table provides the following information per item:

* id (bigint) Unique id
* serial_number (string) Serial Number
* name (string) Name
* version (string) Version (up to 255 characters)
* bundleid (string) Bundle ID
* bundlename (string) Bundle Name
* path (string) Path

Configuration
-------------

The inventory module has settings that can be managed by adding them to the server environment variables or the `.env` file.

#### BUNDLEID_IGNORELIST

List of bundle-ids to be ignored when processing inventoryThe list is processed using regex, examples:

Skip  all virtual windows apps created by parallels and VMware
```bash
BUNDLEID_IGNORELIST='com.parallels.winapp.*, com.vmware.proxyApp.*'
```
Skip all Apple apps, except iLife, iWork and Server
```bash
BUNDLEID_IGNORELIST='com.apple.(?!iPhoto)(?!iWork)(?!Aperture)(?!iDVD)(?!garageband)(?!iMovieApp)(?!Server).*'
```
Skip all apps with empty bundle-id's
```bash
BUNDLEID_IGNORELIST='^$'
```

Defaults:
```bash
BUNDLEID_IGNORELIST='com.parallels.winapp.*,com.vmware.proxyApp.*, com.apple.print.PrinterProxy, com.google.Chrome.app.*'
```

#### BUNDLEPATH_IGNORELIST

List of bundle-paths to be ignored when processing inventory. The list is processed using regex, examples:

Skip all apps in /System/Library
```bash
BUNDLEPATH_IGNORELIST='/System/Library/.*'
```
Skip all apps that are contained in an app bundle (Please note that backslashes need to be escaped)
```bash
BUNDLEPATH_IGNORELIST='.*\\.app\\/.*\\.app'
```

Defaults:
```bash
BUNDLEPATH_IGNORELIST='/System/Library/.*, /System/Applications/.*, .*/Library/AutoPkg.*, /.DocumentRevisions-V100/.*, /Library/Application Support/Adobe/Uninstall/.*, .*/Library/Application Support/Google/Chrome/Default/Web Applications/.*, .*/Library/Application Support/Firefox/Profiles/.*.default/storage/default/.*'
```

#### APPS_TO_TRACK

Apps Version Widget

List of applications, by name, that you want to see in the apps
version report. If this is not set the report page will appear empty.
Matching is exact by app name and must be an array.

```bash
APPS_TO_TRACK='Google Chrome, Firefox, Microsoft Teams, Slack, Visual Studio Code'
```

You can also define this setting in YAML at:

`local/module_configs/inventory.yml`

Example:

```yaml
apps_to_track:
  - Google Chrome
  - Firefox
  - Microsoft Teams
  - Slack
  - Visual Studio Code
```

If `apps_to_track` is present in `local/module_configs/inventory.yml`, it is used for the report/widgets. Otherwise, `APPS_TO_TRACK` from `.env` is used.

You can also track by bundle ID (recommended when app names overlap), and optionally set a display label:

```yaml
apps_to_track:
  - label: Claude
    bundleid: com.anthropic.claude
  - label: Claude Code
    bundleid: com.anthropic.claudecode
  - name: Google Chrome
```

#### Single app widget

Starting with MunkiReport v5.2.0 you can also use multiple widgets that each track a single application. This way you have more control over your dashboard and you can track different apps in different dashboards. To accomplish this, pass the `appName` and `widget` variables to the widget using the dashboard yaml file.

Note that you still can use the `APPS_TO_TRACK` configuration by not passing in `appName`.

Example: 

```
display_name: My Awesome Dashboard
hotkey: q
row1:
    app1: {appName: "Safari", widget: "app"}
    app2: {appName: "Visual Studio Code", widget: "app"}
    messages:
row2:
    new_clients:
    pending_apple:
    pending_munki:
row3:
    munki:
    disk_report:
    uptime:
```
