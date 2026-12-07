# ArchiMap Plus DEV CHANGELOG
<!-- changelog-format: 2 -->

## [4.0.0-dev] - 2026-12-07

*Working version: 4.0.0-beta.1. Branch `feature/glpi12` (from `feature/rename_plugin`). Never shipped.*

### Features

- **GLPI 12 compatibility** (`MIN_GLPI 12.0.0`, `MAX_GLPI 12.1.0`): removed `Hooks::CSRF_COMPLIANT`, `Plugin::getWebDir()`, `inc/includes.php`, `Html::displayRightError`, `doQueryOrDie`, `utf8_decode`, and the `X-Glpi-Csrf-Token`/`_glpi_csrf_token` usage in the drawio JS (GLPI 12 validates with `Sec-Fetch-Site`/`Origin`). Typed inherited properties (`$rightname`, `$dohistory`, `$usenotepad`, `$can_be_translated`, relation `$itemtype_*`/`$items_id_*`/`$take_entity_*`, diagram `$itemtype`/`$items_id`).
- **Entity restriction:** `getEntitiesRestrictRequest()` replaced by `PluginArchimapGraph::getEntitiesRestrictSQL()` (built on `getEntitiesRestrictCriteria()`); used in `graph.class.php`, `graph_item.class.php` and `hook.php`.
- **Dropdown front files** (graphstate, graphtype, configtype and their forms) now return `GenericListController`/`DropdownFormController` responses with the class set explicitly, because the plugin key `archimapplus` does not match the class prefix `PluginArchimap` used by core auto-routing.
- Added `phpstan.neon` (level 5) and `autoloader-suffix: Archimapplus` in `composer.json` (G12-15).
- `inc/` → `src/` migration deliberately not done: the PSR-4 namespace would make the core derive `glpi_plugin_archimapplus_*` tables instead of the existing `glpi_plugin_archimap_*`.

### Bugs

- `diagram-editor.js`: `getTitle()` returned the name field element instead of its value (toolbar showed `[object Object]`).
- `public/drawio-integration/ajax/autocomplete.php`: `utf8_decode()` on the search term broke accented searches; `doQuery()` on a missing source table returned HTTP 500, now wrapped in try/catch and returns no results. `linkgraph.php`/`unlinkgraph.php`: same `utf8_decode()` removed.
- `getconfig.php`: `ORDER BY` only on the first column (max_sort_length warning).
- `uninstall` left `glpi_plugin_archimap_graphlevels/graphstates/graphtypes` and the right `plugin_archimap_open_ticket`.
- `copystylestodb.php`, `copystylestofile.php`, `dropdownTypeArchimap.php` relied on an implicit `$DB` (now `global $DB`); `Toolbox::logError()` (does not exist) replaced by `Toolbox::logInFile()`; removed the `Plugin::migrateItemType()` calls in `hook.php` (removed from core); `delete($_POST, 1)` → `true`.
- **Security (audit C-01, C-02, C-03, C-05, C-06, M-02, L-01):** new `inc/ajaxguard.class.php` (`PluginArchimapAjaxguard`). All `public/drawio-integration/ajax/*` endpoints now call `checkRead()`/`checkUpdate()`/`checkConfig()` (central interface + `plugin_archimap` READ/UPDATE, or `plugin_archimap_configuration` UPDATE for `putconfig`/`postconfig`). `autocomplete`, `getcustomproperties`, `gettables`, `showcolumns` no longer concatenate request data: table names are validated (`glpi_*`, existing, not in `BLOCKED_TABLES`: users, auth*, apiclients, configs, oauth*, certificates, profiles*, plugin config...), and columns / joins / `othercriteria` / `jointcriteria` / `ordercriteria` are tokenized against a whitelist (identifiers, integers, simple quoted strings, comparison operators, AND/OR/NOT/LIKE/IN/IS/NULL) and re-emitted with quoted identifiers and `$DB->quote()`; functions, subqueries, comments and reserved words are refused with HTTP 400. Entity restriction is added when the table has `entities_id`. `showcolumns` only accepts `Field = 'x'`. `getconfig` only accepts the real columns, uses `$DB->request()` and hides `APP_TOKEN` from users without the configuration right. `putconfig`/`postconfig` use `$DB->insert()/update()` and `isValidConfig()` (known `type`; `STYLEFILE` value must be a plain `*.xml` file name), and `copystylestofile.php`/`copystylestodb.php` re-check it before building the path (it used to be `../styles/<value>`, i.e. arbitrary file write). `getfile.php` accepts only the two image folders (resolved with `realpath()`) and returns base names, not server paths or file contents; `putfile.php` only writes `images/<name>.<ext>`, checks the content with `getimagesizefromstring()` and no longer writes the stray `img.<ext>` (the tracked `ajax/img.png` is removed). `front/linkgraph.php` and `front/unlinkgraph.php` need POST (GET was CSRF-able), the update right on the diagram, validated itemtype (`getTypes()`) and integer ids. `PluginArchimapGraph::link()` validates itemtype/ids read from the diagram XML and uses `$DB->delete()` and quoted values.
- Not changed on purpose: `updategraph.php` still doubles single quotes in the diagram (`str_replace("'", "''", ...)`), a leftover of the GLPI 10 input escaping; it is inherited behaviour and is not part of this security step.
