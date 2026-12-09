# ArchiMap Plus CHANGELOG
<!-- changelog-format: 2 -->

## [Unreleased]

*Working version: 4.0.0.1-beta.1.*

### Features

- Compatible with GLPI 12.0.x (GLPI 11 and earlier are no longer supported by this version).
- Spanish (Spain) translation added; the new texts are translated into Spanish and French, and the empty entries of the Spanish (Ecuador) and French catalogs are filled in.
- Diagrams configuration: the type is now a list with help texts, the value is a large text area, and a library or style sheet can be loaded from an XML file. Entries are validated when saved.

### Bugs

- The diagram editor no longer shows "[object Object]" next to the Save button.
- On a new installation the installing profile (Super-Admin) gets the configuration right; on updates the rights of every profile are kept as they were.
- The diagrams configuration list shows the Type (link) and Key columns by default, and no longer fails when the removed "Last update" column was displayed.
- Users without the configuration right now get the permission error directly instead of being asked for their password first.
- Diagram tabs (Diagram, Drawing pane, Associated items, the Diagrams tab of assets and the Diagrams tab of the profile form) and the diagram form header now show an icon, like the rest of the GLPI tabs.
- Known issue: the Dataflow shape of the editor looks up the tables of the Dataflows plugin (which requires the archisw and statecheck plugins); without them, typing in such a link shows an autocomplete error pop-up. The other links work normally.
- The "Associate a graph" form of the Diagrams tab on assets no longer clips the dropdown border and keeps the info button next to the dropdown.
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
- The plugin configuration (page and editor configuration requests) now requires re-authentication, and the editor no longer accepts messages from other origins or can be framed by other sites.
- Profile rights are no longer written into the session of other profiles.
- The diagram editor queries no longer return data from other entities, nor from tables that are not scoped to an entity (followups, tasks...).
- A link shape expression can no longer be used to run code through an item name.
- Diagram items can only be linked when the user can see them, and the unused application token is removed from the database.
- The style copy helpers are no longer reachable as endpoints.
- Opening a diagram from a list or a link now shows its form tab instead of the full screen editor, even if the drawing tab was the last one used.
- Adding items to a diagram, associating a diagram from an item, and the type, status and configuration type dropdowns no longer point to a page that does not exist after the plugin rename.
- Associating a diagram from the tab of a recursive asset now lists the diagrams again.
