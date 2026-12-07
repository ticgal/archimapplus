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

PluginArchimapAjaxguard::checkRead();

$cells = PluginArchimapAjaxguard::jsonBody();
$data  = [];
if (count($cells) > PluginArchimapAjaxguard::MAX_CELLS) {
   PluginArchimapAjaxguard::deny('Too many cells');
}
foreach ($cells as $id => $cell) {
   if (!is_array($cell) || !isset($cell['key'], $cell['tablename']) || !ctype_digit((string) $id)) {
      continue;
   }
   $table = PluginArchimapAjaxguard::tableOrFalse($cell['tablename']);
   if ($table === false) {
      continue;
   }
   $joinextra     = '';
   $jointtables   = PluginArchimapAjaxguard::joins((string) ($cell['jointtables'] ?? ''), $joinextra);
   $jointcolumns  = PluginArchimapAjaxguard::columns((string) ($cell['jointcolumns'] ?? ''), true);
   $jointcolumns  = $jointcolumns ? ', ' . implode(', ', array_column($jointcolumns, 'sql')) : '';
   $jointcriteria = PluginArchimapAjaxguard::criteria((string) ($cell['jointcriteria'] ?? ''));
   $query = "SELECT " . $DB->quoteName($table) . ".`id` AS `glpi_id`" . $jointcolumns
      . " FROM " . $DB->quoteName($table) . $jointtables
      . " WHERE " . $DB->quoteName($table) . ".`id` = " . (int) $id
      . $jointcriteria
      . PluginArchimapAjaxguard::entityRestriction($table)
      . $joinextra
      . " LIMIT 1";
   try {
      $result = $DB->doQuery($query);
   } catch (\Throwable $e) {
      $result = false;
   }
   if ($result) {
      $data[(string) $cell['key']] = $DB->fetchAssoc($result);
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($data);
