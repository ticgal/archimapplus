<?php
/*
 -------------------------------------------------------------------------
 Archimap plugin for GLPI
 Copyright (C) 2009-2018 by Eric Feron.
 -------------------------------------------------------------------------

 LICENSE
      
 This file is part of Archimap.

 Archimap is free software; you can redistribute it and/or modify
 it under the terms of the GNU General Public License as published by
 the Free Software Foundation; either version 2 of the License, or
 at your option any later version.

 Archimap is distributed in the hope that it will be useful,
 but WITHOUT ANY WARRANTY; without even the implied warranty of
 MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 GNU General Public License for more details.

 You should have received a copy of the GNU General Public License
 along with Archimap. If not, see <http://www.gnu.org/licenses/>.
 --------------------------------------------------------------------------
 */

global $DB;

// State-changing action: POST only, never GET (GET requests are not checked against CSRF)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
   PluginArchimapAjaxguard::deny('POST required', 405);
}
PluginArchimapAjaxguard::checkUpdate();

$graphs_id = (int) ($_POST['plugin_archimap_graphs_id'] ?? 0);
$graph     = new PluginArchimapGraph();
if ($graphs_id <= 0 || !$graph->getFromDB($graphs_id) || !$graph->can($graphs_id, UPDATE)) {
   PluginArchimapAjaxguard::deny('Graph not found', 404);
}
$itemtype = (string) ($_POST['itemtype'] ?? '');
if (!in_array($itemtype, PluginArchimapGraph::getTypes(true), true)) {
   PluginArchimapAjaxguard::deny("Invalid 'itemtype' parameter");
}
$DB->delete('glpi_plugin_archimap_graphs_items', [
   'plugin_archimap_graphs_id' => $graphs_id,
   'itemtype'                  => $itemtype,
]);
