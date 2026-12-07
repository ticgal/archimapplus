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

if (!isset($_GET['table']) || !isset($_GET['columns'])) {
   PluginArchimapAjaxguard::deny("No 'table' or 'columns' parameter");
}
$table = PluginArchimapAjaxguard::table($_GET['table']);
$columns = PluginArchimapAjaxguard::columns((string) $_GET['columns'], false, $table);
if (!$columns) {
   PluginArchimapAjaxguard::deny("No 'columns' parameter");
}
$joinextra     = '';
$jointtables   = PluginArchimapAjaxguard::joins((string) ($_GET['jointtables'] ?? ''), $joinextra);
$jointcolumns  = PluginArchimapAjaxguard::columns((string) ($_GET['jointcolumns'] ?? ''), true);
$jointcolumns  = $jointcolumns ? ', ' . implode(', ', array_column($jointcolumns, 'sql')) : '';
$jointcriteria = PluginArchimapAjaxguard::criteria(urldecode((string) ($_GET['jointcriteria'] ?? '')));
$othercriteria = PluginArchimapAjaxguard::condition(htmlspecialchars_decode(urldecode((string) ($_GET['othercriteria'] ?? ''))));
$ordercriteria = PluginArchimapAjaxguard::orderBy(htmlspecialchars_decode(urldecode((string) ($_GET['ordercriteria'] ?? ''))));
$term          = (string) ($_GET['term'] ?? '');

$like = [];
foreach ($columns as $column) {
   $like[] = $column['sql'] . ' LIKE ' . $DB->quote('%' . $term . '%');
}
$query = "SELECT " . $DB->quoteName($table) . ".`id`" . $jointcolumns
   . " FROM " . $DB->quoteName($table) . $jointtables
   . " WHERE (" . implode(' OR ', $like) . ")"
   . $jointcriteria
   . ($othercriteria !== '' ? " AND (" . $othercriteria . ")" : "")
   . PluginArchimapAjaxguard::entityRestriction($table)
   . $joinextra
   . $ordercriteria;

$datas = [];
$query .= " LIMIT 200";
try {
   $result = $DB->doQuery($query);
} catch (\Throwable $e) {
   $result = false;
}
if ($result) {
   while ($data = $DB->fetchAssoc($result)) {
      $datas[] = $data;
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($datas ?: '');
