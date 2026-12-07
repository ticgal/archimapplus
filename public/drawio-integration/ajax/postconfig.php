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

PluginArchimapAjaxguard::checkConfig();

$keys     = PluginArchimapAjaxguard::jsonBody();
$datas    = [];
$nbstyles = 0;
foreach ($keys as $key => $typevalue) {
   if (!is_array($typevalue) || !isset($typevalue['type'], $typevalue['value'])
       || !is_string($typevalue['type']) || !is_string($typevalue['value'])) {
      continue;
   }
   $type = $typevalue['type'];
   $key  = (string) $key;
   if (!PluginArchimapAjaxguard::isValidConfig($type, $key, $typevalue['value'])) {
      PluginArchimapAjaxguard::deny('Invalid configuration entry');
   }
   $DB->update('glpi_plugin_archimap_configs', ['value' => $typevalue['value']], ['type' => $type, 'key' => $key]);
   $datas[$key] = $DB->getAffectedRows();
   if ($type == 'STYLE') {
      $nbstyles++;
   }
}
header('Content-Type: application/json; charset=UTF-8');
echo json_encode($datas);
if ($nbstyles) {
   include (Plugin::getPhpDir("archimapplus")."/public/drawio-integration/ajax/copystylestofile.php"); // copy STYLE entries into file
}
