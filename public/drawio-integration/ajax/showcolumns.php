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

$tablefields = PluginArchimapAjaxguard::jsonBody();
$datas       = [];
foreach ($tablefields as $id => $criteria) {
   if (!is_array($criteria) || !isset($criteria['table'])) {
      continue;
   }
   $table = PluginArchimapAjaxguard::tableOrFalse($criteria['table']);
   if ($table === false) {
      continue;
   }
   // the only filter the editor uses is "Field = 'name'"
   $field = null;
   if (!empty($criteria['where'])) {
      if (!preg_match("/^\s*Field\s*=\s*'([A-Za-z0-9_]+)'\s*$/", (string) $criteria['where'], $matches)) {
         continue;
      }
      $field = $matches[1];
   }
   try {
      $result = $DB->doQuery("SHOW COLUMNS FROM " . $DB->quoteName($table));
   } catch (\Throwable $e) {
      continue;
   }
   while ($data = $DB->fetchAssoc($result)) {
      if ($field === null || $data['Field'] === $field) {
         $datas[$id] = $data;
      }
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($datas);
