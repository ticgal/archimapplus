# ArchiMap Plus CHANGELOG
<!-- changelog-format: 2 -->

## [Unreleased]

*Working version: 4.0.0-beta.1.*

### Features

- Compatible with GLPI 12.0.x (GLPI 11 and earlier are no longer supported by this version).

### Bugs

- The diagram editor no longer shows "[object Object]" next to the Save button.
- Searching with accented characters in the editor autocomplete now returns results.
- The autocomplete no longer fails with an error when the source plugin is not installed.
- Uninstalling the plugin now removes all its tables and rights.
- Saving the editor styles no longer fails.
- The diagram editor endpoints now require the plugin rights and only run validated queries on allowed tables.
- The diagram editor can no longer save images outside its images folder or list other folders.
- The link and unlink diagram endpoints now require POST and the update right on the diagram.
