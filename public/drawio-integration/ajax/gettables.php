<?php
/*
 -------------------------------------------------------------------------
 Archimap plugin for GLPI
 Copyright (C) 2009-2021 by Eric Feron.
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

PluginArchimapAjaxguard::checkUpdate();

$tables = PluginArchimapAjaxguard::jsonBody();
$datas  = [];
foreach ($tables as $key => $tablecolumn) {
   if (!is_array($tablecolumn) || !isset($tablecolumn['table'], $tablecolumn['column'])) {
      continue;
   }
   $table = PluginArchimapAjaxguard::tableOrFalse($tablecolumn['table']);
   if ($table === false) {
      continue;
   }
   $columns = PluginArchimapAjaxguard::columns((string) $tablecolumn['column'], false, $table);
   if (!$columns) {
      continue;
   }
   $query = "SELECT DISTINCT " . implode(', ', array_column($columns, 'sql'))
      . " FROM " . $DB->quoteName($table)
      . ' WHERE 1=1' . PluginArchimapAjaxguard::entityRestriction($table)
      . " LIMIT 1000";
   try {
      $result = $DB->doQuery($query);
   } catch (\Throwable $e) {
      continue;
   }
   while ($data = $DB->fetchAssoc($result)) {
      $datas[$key][] = count($columns) == 1 ? $data[$columns[0]['name']] : $data;
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($datas);
