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

PluginArchimapAjaxguard::checkRead();

$allowed_columns = ['id', 'type', 'key', 'value', 'date_mod'];
$can_config      = Session::haveRight('plugin_archimap_configuration', UPDATE);
$tables          = PluginArchimapAjaxguard::jsonBody();
$datas           = [];
foreach ($tables as $key => $tablecolumn) {
   if (!is_array($tablecolumn) || !isset($tablecolumn['column'])) {
      continue;
   }
   $columns = array_values(array_filter(array_map('trim', explode(",", (string) $tablecolumn['column']))));
   if (!$columns || array_diff($columns, $allowed_columns)) {
      PluginArchimapAjaxguard::deny('Invalid column');
   }
   $where = [];
   if (isset($tablecolumn['type'])) {
      $where['type'] = strtok((string) $tablecolumn['type'], " (\t"); // take only first word
   }
   if (isset($tablecolumn['key'])) {
      $where['key'] = strtok((string) $tablecolumn['key'], " (\t");
   }
   if (!$can_config) {
      // the application token is only visible to those who can configure the plugin
      $where[] = ['NOT' => ['type' => 'APP_TOKEN']];
   }
   $criteria = ['SELECT' => $columns, 'FROM' => 'glpi_plugin_archimap_configs', 'ORDER' => [$columns[0]]];
   if ($where) {
      $criteria['WHERE'] = $where;
   }
   $found = false;
   foreach ($DB->request($criteria) as $data) {
      $datas[$key][$data[$columns[0]]] = $data;
      $found = true;
   }
   if (!$found) {
      $datas[$key]["error"]["msg"] = "No data found";
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($datas);
