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
- Names, serial numbers, comments and configuration values are now escaped when displayed.
- The diagram editor no longer sends the user's API token to the browser.
- The package no longer includes third-party demo and test pages, which allowed file uploads to the server.
- The "Associated items" tab no longer fails when a diagram is linked to an entity.
- Massive actions on diagrams (add item, transfer, install, duplicate) now check the user's rights and entity.
- Linking and unlinking an item from a diagram no longer swaps its columns when looking up the relation.
- The plugin configuration now requires re-authentication, and the editor no longer accepts messages from other origins or can be framed by other sites.
- Profile rights are no longer written into the session of other profiles.
