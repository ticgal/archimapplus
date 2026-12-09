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

header("Content-Type: text/html; charset=UTF-8");
Html::header_nocache();

Session::checkCentralAccess();

// Make a select box
if (isset($_POST["graphtype"]) && is_numeric($_POST["graphtype"])) {
   $used = [];

   global $DB;
   // Clean used array
   if (isset($_POST['used']) && is_array($_POST['used']) && (count($_POST['used']) > 0)) {
      $ids = array_values(array_filter(array_map('intval', $_POST['used'])));
      if (count($ids)) {
         foreach ($DB->request([
            'SELECT' => 'id',
            'FROM'   => 'glpi_plugin_archimap_graphs',
            'WHERE'  => ['id' => $ids, 'plugin_archimap_graphtypes_id' => (int) $_POST['graphtype']]
         ]) as $data) {
            $used[$data['id']] = $data['id'];
         }
      }
   }

   // entity: nothing, one entity id, or the list of entity ids of a recursive asset
   $entity = $_POST['entity'] ?? null;
   if (is_array($entity)) {
      $entity = array_values(array_map('intval', array_filter($entity, 'is_numeric')));
   }
   $entity_valid = isset($_POST['entity'])
      && (empty($entity) || is_numeric($entity) || is_array($entity));

    if (isset($_POST['myname']) && preg_match('/^[a-zA-Z0-9_]+$/',$_POST['myname'])
   && $entity_valid
   && isset($_POST['rand']) && is_numeric($_POST['rand']))
      Dropdown::show('PluginArchimapGraph',
                  ['name'      => $_POST['myname'],
					'used'      => $used,
					'width'     => '100%',
					'entity'    => $entity,
					'rand'      => $_POST['rand'],
					'condition' => ["glpi_plugin_archimap_graphs.plugin_archimap_graphtypes_id"=>$_POST["graphtype"]]]);

}

?>
