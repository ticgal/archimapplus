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

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

class PluginArchimapGraph extends CommonDBTM {

   public bool $dohistory = true;
   public static string $rightname = "plugin_archimap";
   protected bool $usenotepad         = true;

   /**
    * SQL text equivalent of the deprecated getEntitiesRestrictRequest()
    * (GLPI 12), built from getEntitiesRestrictCriteria().
    *
    * @param string $separator    'AND' / 'OR' prefix (empty string for none)
    * @param string $table        table name
    * @param string $value        entity (or array of entities), '' = active entities
    * @param bool   $is_recursive include parent entities
    *
    * @return string
    */
   static function getEntitiesRestrictSQL($separator, $table, $value = '', $is_recursive = false) {
      global $DB;

      $criteria = getEntitiesRestrictCriteria($table, '', $value, $is_recursive);
      if (empty($criteria)) {
         return '';
      }
      $iterator = new \DBmysqlIterator($DB);
      $sql    = $iterator->analyseCrit($criteria);
      $values = $iterator->getValues();

      // analyseCrit() leaves "?" placeholders: inline the values (entity ids)
      $sql = preg_replace_callback('/\?/', function () use (&$values, $DB) {
         $value = array_shift($values);
         return is_int($value) ? (string) $value : $DB->quote((string) $value);
      }, $sql);

      return ' ' . trim($separator) . ' (' . $sql . ') ';
   }
   
// Register other types to be linked to diagrams
   static $types = ['Computer',
                    'NetworkEquipment',
					'Software',
					'Group',
					'Entity',
                    'Project',
                    'ProjectTask',
					'PluginDatabasesDatabase',
                    'PluginDataflowsDataflow',
                    'PluginArchiswSwcomponent',
                    'PluginWebapplicationsWebapplication'];

   static function getTypeName($nb=0) {

      return _n('Diagram', 'Diagrams', $nb, 'archimapplus');
   }

   static function getIcon() {
      return "ti ti-schema";
   }

   static function getFormURL($full = true) {
      global $CFG_GLPI;

      $url = '/plugins/archimapplus/front/graph.form.php';
      if ($full) {
         return $CFG_GLPI['root_doc'].$url;
      }
      return $url;
   }

   /**
    * Links to a diagram always open its form tab: GLPI remembers the last tab used, and the drawing
    * tab starts the full screen editor, which hides the tabs (users coming back with the browser
    * arrow would land on a page that looks broken).
    */
   static function getFormURLWithID($id = 0, $full = true) {
      // "forcetab" cannot be used: core derives the itemtype from the URL (pluginarchimapplusgraph, with the
      // plugin key), which is not the class name this plugin uses (PluginArchimapGraph)
      return parent::getFormURLWithID($id, $full)
         . '&itemtype=' . urlencode(self::getType())
         . '&glpi_tab=' . urlencode(self::getType() . '$main');
   }

   static function getSearchURL($full = true) {
      global $CFG_GLPI;

      $url = '/plugins/archimapplus/front/graph.php';
      if ($full) {
         return $CFG_GLPI['root_doc'].$url;
      }
      return $url;
   }

   function getTabNameForItem(CommonGLPI $item, $withtemplate=0) {

      if ($item->getType()=='Supplier') {
         $nb = $_SESSION['glpishow_count_on_tabs'] ? self::countForItem($item) : 0;
         return self::createTabEntry(self::getTypeName(2), $nb, null, self::getIcon());
      }
      return '';
   }


   static function displayTabContentForItem(CommonGLPI $item, $tabnum=1, $withtemplate=0) {

      if ($item->getType()=='Supplier') {
         $self = new self();
         $self->showPluginFromSupplier($item->getField('id'));
      }
      return true;
   }

   static function countForItem(CommonDBTM $item) {

      $dbu = new DbUtils();
      return $dbu->countElementsInTable('glpi_plugin_archimap_graphs',
                                  "`suppliers_id` = '".$item->getID()."'");
   }

   //clean if diagrams are deleted
   function cleanDBonPurge() {

//      $temp = new PluginArchimapGraph_Item();
//      $temp->deleteByCriteria(['plugin_archimap_graphs_id' => $this->fields['id']]);
   }

   // search fields from GLPI 9.3 on
   function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'   => 'common',
         'name' => self::getTypeName(2)
      ];

      $tab[] = [
         'id'            => '1',
         'table'         => $this->getTable(),
         'field'         => 'name',
         'name'          => __('Name'),
         'datatype'      => 'itemlink',
         'itemlink_type' => $this->getType()
      ];

      $tab[] = [
         'id'       => '2',
         'table'    => $this->getTable(),
         'field'    => 'shortdescription',
         'name'     => __('Description'),
         'datatype' => 'text'
      ];

      $tab[] = [
         'id'       => '5',
         'table'    => 'glpi_plugin_archimap_graphtypes',
         'field'    => 'name',
         'name'     => PluginArchimapGraphtype::getTypeName(1),
         'datatype' => 'dropdown'
      ];

      $tab[] = [
         'id'       => '6',
         'table'    => 'glpi_plugin_archimap_graphstates',
         'field'    => 'name',
         'name'     => PluginArchimapGraphstate::getTypeName(1),
         'datatype' => 'dropdown'
      ];

      $tab[] = [
         'id'        => '11',
         'table'     => 'glpi_users',
         'field'     => 'name',
         'linkfield' => 'users_id',
         'name'      => __('Graph Maintainer','archimapplus'),
         'datatype'  => 'dropdown',
         'right'     => 'interface'
      ];

      $tab[] = [
         'id'        => '12',
         'table'     => 'glpi_groups',
         'field'     => 'name',
         'linkfield' => 'groups_id',
         'name'      => __('Graph Owner','archimapplus'),
         'condition' => '`is_assign`',
         'datatype'  => 'dropdown'
      ];

      $tab[] = [
         'id'            => '16',
         'table'         => $this->getTable(),
         'field'         => 'date_mod',
         'massiveaction' => false,
         'name'          => __('Last update'),
         'datatype'      => 'datetime'
      ];

      $tab[] = [
         'id'            => '71',
         'table'         => 'glpi_plugin_archimap_graphs_items',
         'field'         => 'items_id',
         'nosearch'      => true,
         'massiveaction' => false,
         'name'          => _n('Associated item', 'Associated items', 2),
         'forcegroupby'  => true,
         'joinparams'    => [
            'jointype' => 'child'
         ]
      ];

      $tab[] = [
         'id'            => '72',
         'table'         => $this->getTable(),
         'field'         => 'id',
         'name'          => __('ID'),
         'datatype'      => 'number'
      ];

      $tab[] = [
         'id'       => '80',
         'table'    => 'glpi_entities',
         'field'    => 'completename',
         'name'     => __('Entity'),
         'datatype' => 'dropdown'
      ];

      $tab[] = [
         'id'    => '81',
         'table' => 'glpi_entities',
         'field' => 'entities_id',
         'name'  => __('Entity') . "-" . __('ID')
      ];

      return $tab;
   }

   //define header form
   function defineTabs($options=[]) {

      $ong = [];
      $this->addDefaultFormTab($ong);
      $this->addStandardTab('PluginArchimapDiagram', $ong, $options);
      $this->addStandardTab('PluginArchimapGraph_Item', $ong, $options);
//      $this->addStandardTab('PluginArchimapScript', $ong, $options);
//      $this->addStandardTab('Ticket', $ong, $options);
//      $this->addStandardTab('Item_Problem', $ong, $options);
//      $this->addStandardTab('Document_Item', $ong, $options);
      $this->addStandardTab('Notepad', $ong, $options);
      $this->addStandardTab('Log', $ong, $options);

      return $ong;
   }

   /*
    * Return the SQL command to retrieve linked object
    *
    * @return a SQL command which return a set of (itemtype, items_id)
    */
/*   function getSelectLinkedItem () {
      return "SELECT `itemtype`, `items_id`
              FROM `glpi_plugin_archimap_graphs_items`
              WHERE `plugin_archimap_graphs_id`='" . $this->fields['id']."'";
   }
*/
   function showForm ($ID, $options=[]) {

      $rand = mt_rand();
      $this->initForm($ID, $options);
      $this->showFormHeader($options);

      echo "<tr class='tab_bg_1'>";
      //name of diagrams
      echo "<td>".__('Name')."</td>";
      echo "<td>";
      echo Html::input('name',['value' => $this->fields['name'], 'id' => "name" , 'maxlength' => 45]);
      echo "</td>";
      //type
      echo "<td>".__('Type').": </td>";
      echo "<td>";
      Dropdown::show('PluginArchimapGraphtype', ['value' => $this->fields['plugin_archimap_graphtypes_id']]);
      echo "</td>";
	  echo "</tr>";
	  
      echo "<tr class='tab_bg_1'>";
      //short description of diagrams
      echo "<td>".__('Short description', 'archimapplus')."</td>";
      echo "<td colspan='3'>";
      echo Html::input('shortdescription',['value' => $this->fields['shortdescription'], 'id' => "shortdescription" , 'maxlength' => 100, 'option' => 'style="width:100%"']);
      echo "</td>";
	  echo "</tr>";
	  
      echo "<tr class='tab_bg_1'>";
      //data owner
      echo "<td>".__('Graph Owner', 'archimapplus')."</td><td>";
      Group::dropdown(['name'      => 'groups_id', 
                        'value'     => $this->fields['groups_id'], 
                        'entity'    => $this->fields['entities_id'], 
                        'condition' => ['is_assign' => 1]
                        ]);
      echo "</td>";
      //technical maintainer
      echo "<td>".__('Graph Maintainer', 'archimapplus')."</td><td>";
      User::dropdown(['name' => "users_id", 'value' => $this->fields["users_id"], 'entity' => $this->fields["entities_id"], 'right' => 'interface']);
      echo "</td>";
      echo "</tr>";
	  
      echo "<tr class='tab_bg_1'>";
      //data owner
      echo "<td>".__('Status')."</td><td>";
      Dropdown::show('PluginArchimapGraphstate', ['value' => $this->fields['plugin_archimap_graphstates_id']]);
      echo "</td>";
      echo "</tr>";

      $this->showFormButtons($options);

      return true;
   }
   
   /**
    * Make a select box for link diagram
    *
    * Parameters which could be used in options array :
    *    - name : string / name of the select (default is plugin_archimap_graphtypes_id)
    *    - entity : integer or array / restrict to a defined entity or array of entities
    *                   (default -1 : no restriction)
    *    - used : array / Already used items ID: not to display in dropdown (default empty)
    *
    * @param $options array of possible options
    *
    * @return nothing (print out an HTML select box)
   **/
   static function dropdownGraph($options=[]) {
      global $DB, $CFG_GLPI;


      $p['name']    = 'plugin_archimap_graphs_id';
      $p['entity']  = '';
      $p['used']    = [];
      $p['display'] = true;

      if (is_array($options) && count($options)) {
         foreach ($options as $key => $val) {
            $p[$key] = $val;
         }
      }

      $where = " WHERE `glpi_plugin_archimap_graphs`.`is_deleted` = '0' ".
                       PluginArchimapGraph::getEntitiesRestrictSQL("AND", "glpi_plugin_archimap_graphs", $p['entity'], true);

      $p['used'] = array_filter($p['used']);
      if (count($p['used'])) {
         $where .= " AND `id` NOT IN (0, ".implode(",",array_map('intval', $p['used'])).")";
      }

      $query = "SELECT *
                FROM `glpi_plugin_archimap_graphtypes`
                WHERE `id` IN (SELECT DISTINCT `plugin_archimap_graphtypes_id`
                               FROM `glpi_plugin_archimap_graphs`
                             $where)
                ORDER BY `name`";
      $result = $DB->doQuery($query);

      $values = [0 => Dropdown::EMPTY_VALUE];

      while ($data = $DB->fetchAssoc($result)) {
         $values[$data['id']] = $data['name'];
      }
      $rand = mt_rand();
      $out  = Dropdown::showFromArray('_graphtype', $values, ['width'   => '260px',
                                                                     'rand'    => $rand,
                                                                     'display' => false]);
      $out = "<div class='d-flex flex-wrap align-items-center justify-content-center gap-2'>" . $out;
      $field_id = Html::cleanId("dropdown__graphtype$rand");

      $params   = ['graphtype' => '__VALUE__',
                        'entity' => $p['entity'],
                        'rand'   => $rand,
                        'myname' => $p['name'],
                        'used'   => $p['used']];

      $out .= Ajax::updateItemOnSelectEvent($field_id,"show_".$p['name'].$rand,
                                            $CFG_GLPI['root_doc'] . "/plugins/archimapplus/ajax/dropdownTypeArchimap.php",
                                            $params, false);
      $out .= "<span id='show_".$p['name']."$rand' style='display:inline-block; width:340px; max-width:100%'>";
      $out .= "</span>\n";
      $out .= "</div>\n";

      $params['graphtype'] = 0;
      $out .= Ajax::updateItem("show_".$p['name'].$rand,
                               $CFG_GLPI['root_doc'] . "/plugins/archimapplus/ajax/dropdownTypeArchimap.php",
                               $params, false);
      if ($p['display']) {
         echo $out;
         return $rand;
      }
      return $out;
   }

   /**
    * For other plugins, add a type to the linkable types
    *
    * @since version 1.3.0
    *
    * @param $type string class name
   **/
   static function registerType($type) {
      if (!in_array($type, self::$types)) {
         self::$types[] = $type;
      }
   }


   /**
    * Type than could be linked to a Rack
    *
    * @param $all boolean, all type, or only allowed ones
    *
    * @return array of types
   **/
   static function getTypes($all=false) {

      if ($all) {
         return self::$types;
      }

      // Only allowed types
      $types = self::$types;

      foreach ($types as $key => $type) {
         if (!class_exists($type)) {
            continue;
         }

         $item = new $type();
         if (!$item->canView()) {
            unset($types[$key]);
         }
      }
      return $types;
   }

   function showPluginFromSupplier($ID,$withtemplate='') {
      global $DB,$CFG_GLPI;

      $item = new Supplier();
      $canread = $item->can($ID,READ);
      $canedit = $item->can($ID,UPDATE);

      $query = "SELECT `glpi_plugin_archimap_graphs`.* "
        ."FROM `glpi_plugin_archimap_graphs` "
        ." LEFT JOIN `glpi_entities` ON (`glpi_entities`.`id` = `glpi_plugin_archimap_graphs`.`entities_id`) "
        ." WHERE `suppliers_id` = ".(int) $ID." "
        . PluginArchimapGraph::getEntitiesRestrictSQL(" AND ", "glpi_plugin_archimap_graphs", '', $this->maybeRecursive());
      $query.= " ORDER BY `glpi_plugin_archimap_graphs`.`name` ";

      $result = $DB->doQuery($query);
      $number = $DB->numrows($result);

      if (Session::isMultiEntitiesMode()) {
         $colsup=1;
      } else {
         $colsup=0;
      }

      if ($withtemplate!=2) echo "<form method='post' action=\"".Plugin::getPhpDir("archimapplus")."/front/graph.form.php\">";

      echo "<div align='center'><table class='tab_cadre_fixe'>";
      echo "<tr><th colspan='".(4+$colsup)."'>"._n('Graph associated', 'Graphs associated', 2, 'archimapplus')."</th></tr>";
      echo "<tr><th>".__('Name')."</th>";
      if (Session::isMultiEntitiesMode())
         echo "<th>".__('Entity')."</th>";
//      echo "<th>".PluginArchimapGraphCategory::getTypeName(1)."</th>";
      echo "<th>".__('Type')."</th>";
      echo "<th>".__('Comments')."</th>";

      echo "</tr>";

      while ($data=$DB->fetch_array($result)) {

         echo "<tr class='tab_bg_1".($data["is_deleted"]=='1'?"_2":"")."'>";
         if ($withtemplate!=3 && $canread && (in_array($data['entities_id'],$_SESSION['glpiactiveentities']) || $data["is_recursive"])) {
            echo "<td class='center'><a href='".Plugin::getPhpDir("archimapplus")."/front/graph.form.php?id=".(int)$data["id"]."'>".htmlescape($data["name"]);
         if ($_SESSION["glpiis_ids_visible"]) echo " (".$data["id"].")";
            echo "</a></td>";
         } else {
            echo "<td class='center'>".htmlescape($data["name"]);
            if ($_SESSION["glpiis_ids_visible"]) echo " (".$data["id"].")";
            echo "</td>";
         }
         echo "</a></td>";
         if (Session::isMultiEntitiesMode())
            echo "<td class='center'>".htmlescape(Dropdown::getDropdownName("glpi_entities",$data['entities_id']))."</td>";
         echo "<td>".htmlescape(Dropdown::getDropdownName("glpi_plugin_archimap_graphtypes",$data["plugin_archimap_graphtypes_id"]))."</td>";
         echo "<td>".htmlescape(Dropdown::getDropdownName("glpi_plugin_archimap_servertypes",$data["plugin_archimap_servertypes_id"]))."</td>";
         echo "<td>".htmlescape($data["comment"])."</td></tr>";
      }
      echo "</table></div>";
      Html::closeForm();
   }
   
   /**
    * @since version 0.85
    *
    * @see CommonDBTM::getSpecificMassiveActions()
   **/
   function getSpecificMassiveActions($checkitem=NULL) {
      $isadmin = static::canUpdate();
      $actions = parent::getSpecificMassiveActions($checkitem);

      if ($_SESSION['glpiactiveprofile']['interface'] == 'central') {
         if ($isadmin) {
            $actions['PluginArchimapGraph'.MassiveAction::CLASS_ACTION_SEPARATOR.'install']    = _x('button', 'Associate');
            $actions['PluginArchimapGraph'.MassiveAction::CLASS_ACTION_SEPARATOR.'uninstall'] = _x('button', 'Dissociate');
            $actions['PluginArchimapGraph'.MassiveAction::CLASS_ACTION_SEPARATOR.'duplicate'] = _x('button', 'Duplicate');

            if (Session::haveRight('transfer', READ)
                     && Session::isMultiEntitiesMode()
            ) {
               $actions['PluginArchimapGraph'.MassiveAction::CLASS_ACTION_SEPARATOR.'transfer'] = __('Transfer');
            }
         }
      }
      return $actions;
   }
   
   /**
    * @since version 0.85
    *
    * @see CommonDBTM::showMassiveActionsSubForm()
   **/
   static function showMassiveActionsSubForm(MassiveAction $ma) {

      switch ($ma->getAction()) {
         case 'plugin_archimap_add_item':
            self::dropdownGraph(['entity' => $_SESSION["glpiactive_entity"]]);
            echo "&nbsp;".
                 Html::submit(_x('button','Post'), ['name' => 'massiveaction']);
            return true;
            break;
         case "install" :
            Dropdown::showSelectItemFromItemtypes(array('items_id_name' => 'item_item',
                                                        'itemtype_name' => 'typeitem',
                                                        'itemtypes'     => self::getTypes(true),
                                                        'checkright'
                                                                        => true,
                                                  ));
            echo Html::submit(_x('button', 'Post'), ['name' => 'massiveaction']);
            return true;
            break;
         case "uninstall" :
            Dropdown::showSelectItemFromItemtypes(array('items_id_name' => 'item_item',
                                                        'itemtype_name' => 'typeitem',
                                                        'itemtypes'     => self::getTypes(true),
                                                        'checkright'
                                                                        => true,
                                                  ));
            echo Html::submit(_x('button', 'Post'), ['name' => 'massiveaction']);
            return true;
            break;
         case "duplicate" :
		    $options = [];
			$options['value'] = 1;
			$options['min'] = 1;
			$options['max'] = 20;
			$options['unit'] = "times";
            Dropdown::showNumber('repeat', $options);
            echo Html::submit(_x('button','Post'), ['name' => 'massiveaction']);
            return true;
            break;
         case "transfer" :
            Dropdown::show('Entity');
            echo Html::submit(_x('button','Post'), ['name' => 'massiveaction']);
            return true;
            break;
    }
      return parent::showMassiveActionsSubForm($ma);
   }
   
   
   /**
    * @since version 0.85
    *
    * @see CommonDBTM::processMassiveActionsForOneItemtype()
   **/
   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item,
                                                       array $ids) {
      global $DB;
      $graph_item = new PluginArchimapGraph_Item();
      $input      = $ma->getInput();
      $types      = self::getTypes(true);
      switch ($ma->getAction()) {
         case "plugin_archimap_add_item":
            // $item is an asset (Computer...) selected in its own list: associate it to a diagram
            $graph = new self();
            $graphs_id = (int) ($input['plugin_archimap_graphs_id'] ?? 0);
            foreach ($ids as $id) {
               if ($graphs_id <= 0 || !in_array($item->getType(), $types, true)
                   || !$item->can($id, READ) || !$graph->can($graphs_id, UPDATE)) {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
                  continue;
               }
               $values = ['plugin_archimap_graphs_id' => $graphs_id,
                          'items_id'                  => $id,
                          'itemtype'                  => $item->getType()];
               if ($graph_item->can(-1, UPDATE, $values) && $graph_item->add($values)) {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
               } else {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
               }
            }
            return;
         case "transfer" :
            if ($item->getType() == 'PluginArchimapGraph') {
               $entities_id = (int) ($input['entities_id'] ?? -1);
               foreach ($ids as $key) {
                  // right on the diagram AND on the target entity
                  if (!$item->can($key, UPDATE) || !Session::haveAccessToEntity($entities_id)) {
                     $ma->itemDone($item->getType(), $key, MassiveAction::ACTION_NORIGHT);
                     $ma->addMessage($item->getErrorMessage(ERROR_RIGHT));
                     continue;
                  }
                  $type = PluginArchimapGraphtype::transfer($item->fields["plugin_archimap_graphtypes_id"], $entities_id);
                  $values = ["id" => $key, "entities_id" => $entities_id];
                  if ($type > 0) {
                     $values["plugin_archimap_graphtypes_id"] = $type;
                  }
                  if ($item->update($values)) {
                     $ma->itemDone($item->getType(), $key, MassiveAction::ACTION_OK);
                  } else {
                     $ma->itemDone($item->getType(), $key, MassiveAction::ACTION_KO);
                  }
               }
            }
            return;
         case 'install' :
         case 'uninstall':
            $itemtype = (string) ($input['typeitem'] ?? '');
            $items_id = (int) ($input['item_item'] ?? 0);
            $target   = in_array($itemtype, $types, true) ? getItemForItemtype($itemtype) : false;
            foreach ($ids as $key) {
               if (!$item->can($key, UPDATE) || !$target || $items_id <= 0 || !$target->can($items_id, READ)) {
                  $ma->itemDone($item->getType(), $key, MassiveAction::ACTION_NORIGHT);
                  $ma->addMessage($item->getErrorMessage(ERROR_RIGHT));
                  continue;
               }
               if ($ma->getAction() == 'install') {
                  $values = ['plugin_archimap_graphs_id' => $key,
                             'items_id'                  => $items_id,
                             'itemtype'                  => $itemtype];
                  $done = $graph_item->can(-1, UPDATE, $values) && $graph_item->add($values);
               } else {
                  $done = $graph_item->deleteItemByGraphsAndItem($key, $items_id, $itemtype);
               }
               $ma->itemDone($item->getType(), $key, $done ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
            }
            return;
         case "duplicate" :
            if ($item->getType() == 'PluginArchimapGraph') {
               $repeat = max(1, min(20, (int) ($input['repeat'] ?? 1)));
               foreach ($ids as $key) {
                  if (!$item->can($key, READ)) {
                     $ma->itemDone('PluginArchimapGraph', $key, MassiveAction::ACTION_NORIGHT);
                     continue;
                  }
                  $values = $item->fields;
                  $name   = $values["name"];
                  unset($values["id"]);
                  $success = false;
                  $failure = false;
                  for ($i = 1 ; $i <= $repeat ; $i++) {
                     $values["name"] = $name . " (Copy $i)";
                     // the copy is created in the entity of the original: the user must be allowed to create there
                     if (!$item->can(-1, CREATE, $values)) {
                        $failure = true;
                        continue;
                     }
                     $newid = $item->add($values); // copy and save the (new) id
                     if ($newid) {
                        $item->link($newid, $values["graph"], " "); // link the new diagram with graph elements
                        $success = true;
                     } else {
                        $failure = true;
                     }
                  }
                  $ma->itemDone('PluginArchimapGraph', $key, $failure && !$success ? MassiveAction::ACTION_KO : MassiveAction::ACTION_OK);
               }
            }
            return;
      }
      parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
   }

   /**
    * Reads the "autocompleteobject"/"glpi_id" pairs of an (encoded) diagram.
    *
    * @param string $graph      encoded graph (url-encoded mxfile)
    * @param array  $itemtypes  accepted itemtypes
    *
    * @return array [itemtype => [items_id => count]]
    */
   private function getLinkedElements($graph, array $itemtypes) {
      libxml_use_internal_errors(true);
      $xml = simplexml_load_string(htmlspecialchars_decode(stripslashes(rawurldecode((string) $graph)))); //parse the decoded and stripped xml representing a graph
      foreach (libxml_get_errors() as $error) {
         Toolbox::logInFile('graph', 'error='.print_r($error, true));
      }
      libxml_clear_errors();
      $elements = [];
      if (!$xml) {
         return $elements;
      }
      foreach ($xml->diagram as $diagram) {
         $inflated = zlib_decode(base64_decode((string) $diagram, true)); // decode the base64 and decompress (inflate) the diagram
         if ($inflated === false) {
            continue;
         }
         $diagramxml = simplexml_load_string(urldecode($inflated)); // url-decode and load the xml into a structure
         if (!$diagramxml) {
            continue;
         }
         foreach ($diagramxml->xpath('//Array[@autocompleteobject]') as $customelement) { // find elements with 'autocompleteobject' in customproperties
            $itemtype = (string) $customelement['autocompleteobject'];
            $item_id  = (string) $customelement['glpi_id'];
            // only registered itemtypes and numeric ids reach the database
            if (!in_array($itemtype, $itemtypes, true) || !ctype_digit($item_id) || (int) $item_id <= 0) {
               continue;
            }
            $item_id = (int) $item_id;
            isset($elements[$itemtype][$item_id]) ? $elements[$itemtype][$item_id] += 1 : $elements[$itemtype][$item_id] = 0;
         }
      }
      return $elements;
   }

   /**
    * An item can be linked to a diagram only when it exists and the user can see it
    * (right on the itemtype and entity of the item).
    */
   static function canLinkItem($itemtype, $items_id) {
      $items_id = (int) $items_id;
      if ($items_id <= 0 || !in_array($itemtype, self::getTypes(true), true)) {
         return false;
      }
      $item = getItemForItemtype($itemtype);
      return $item && $item::canView() && $item->getFromDB($items_id) && $item->canViewItem();
   }

   function link($ID, $newgraph, $oldgraph=NULL) {
      global $DB;
      $ID = (int) $ID;
      if ($ID <= 0) {
         return;
      }
      $itemtypes   = self::getTypes(true);
      $newelements = $this->getLinkedElements($newgraph, $itemtypes);

      if (!$oldgraph) {
         $data = $DB->request(['SELECT' => 'graph', 'FROM' => 'glpi_plugin_archimap_graphs', 'WHERE' => ['id' => $ID]])->current();
         $oldgraph = $data['graph'] ?? '';
      }
      $oldelements = $this->getLinkedElements($oldgraph, $itemtypes);

      // elements that disappeared from the diagram are unlinked
      foreach ($oldelements as $itemtype => $arr_id) {
         $removed = [];
         foreach (array_keys($arr_id) as $item_id) {
            if (!isset($newelements[$itemtype][$item_id])) {
               $removed[] = $item_id;
            }
         }
         if ($removed) {
            $DB->delete('glpi_plugin_archimap_graphs_items', [
               'plugin_archimap_graphs_id' => $ID,
               'itemtype'                  => $itemtype,
               'items_id'                  => $removed,
            ]);
         }
      }
      // new elements are linked
      foreach ($newelements as $itemtype => $arr_id) {
         $rows = [];
         foreach (array_keys($arr_id) as $item_id) {
            if (!isset($oldelements[$itemtype][$item_id]) && self::canLinkItem($itemtype, $item_id)) {
               $rows[] = '(' . $ID . ',' . (int) $item_id . ',' . $DB->quote($itemtype) . ')';
            }
         }
         if ($rows) {
            $DB->doQuery("INSERT IGNORE `glpi_plugin_archimap_graphs_items` (`plugin_archimap_graphs_id`,`items_id`,`itemtype`) VALUES " . implode(',', $rows));
         }
      }
   }
}
?>
