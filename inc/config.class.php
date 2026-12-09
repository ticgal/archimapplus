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

class PluginArchimapConfig extends CommonDBTM {

   public bool $dohistory = true;
   public static string $rightname = "plugin_archimap_configuration";

   /**
    * Editing the plugin configuration requires a recent re-authentication, like the core Config.
    */
   protected static function itemTypeRequiresReauthentication(): bool {
      return true;
   }
   protected bool $usenotepad         = true;
   
   static function getTypeName($nb=0) {

      return __('Diagrams configuration', "archimapplus");
   }

   static function getFormURL($full = true) {
      global $CFG_GLPI;

      $url = '/plugins/archimapplus/front/config.form.php';
      if ($full) {
         return $CFG_GLPI['root_doc'].$url;
      }
      return $url;
   }

   static function getSearchURL($full = true) {
      global $CFG_GLPI;

      $url = '/plugins/archimapplus/front/config.php';
      if ($full) {
         return $CFG_GLPI['root_doc'].$url;
      }
      return $url;
   }

   // search fields from GLPI 9.3 on
   function rawSearchOptions() {

      $tab = [];

      $tab[] = [
         'id'   => 'common',
         'name' => self::getTypeName(2)
      ];

      $tab[] = [
         'id'       => '1',
         'table'    => $this->getTable(),
         'field'    => 'type',
         'name'     => __('Type'),
         'datatype'      => 'itemlink',
         'itemlink_type' => $this->getType()
      ];

      $tab[] = [
         'id'            => '2',
         'table'         => $this->getTable(),
         'field'         => 'key',
         'name'          => __('Key'),
         'datatype'		 => 'text'
      ];

      $tab[] = [
         'id'            => '72',
         'table'         => $this->getTable(),
         'field'         => 'id',
         'name'          => __('ID'),
         'datatype'      => 'number'
      ];

      return $tab;
   }


   /**
    * Types of entries of the table, with the texts shown in the form.
    *
    * @return array
    */
   static function getConfigTypes() {
      return [
         'LIBS' => [
            'label' => __('Standard shape libraries', 'archimapplus'),
            'help'  => __('Standard drawio libraries offered in the editor side panel, separated by ";" (example: archimate3;bpmn;uml).', 'archimapplus'),
            'key'   => __('The key must be empty.', 'archimapplus'),
            'file'  => false,
         ],
         'LIBXML' => [
            'label' => __('Custom shape library', 'archimapplus'),
            'help'  => __('Custom library exported from drawio (an <mxlibrary> XML).', 'archimapplus'),
            'key'   => __('The key is the name of the library shown to users.', 'archimapplus'),
            'file'  => true,
         ],
         'STYLE' => [
            'label' => __('Style sheet', 'archimapplus'),
            'help'  => __('Styles reusable in the editor (XML fragment with <add as="..."> entries).', 'archimapplus'),
            'key'   => __('The key is the name of the style sheet.', 'archimapplus'),
            'file'  => true,
         ],
         'STYLEFILE' => [
            'label' => __('Style file', 'archimapplus'),
            'help'  => __('File of public/drawio-integration/styles used to export the styles (name ending in .xml).', 'archimapplus'),
            'key'   => __('The key must be SOURCE or DESTINATION.', 'archimapplus'),
            'file'  => false,
         ],
      ];
   }

   /**
    * Checks an entry before saving it.
    *
    * @return string|true the error message, or true when the entry is valid
    */
   static function checkEntry($type, $key, $value, $ignore_id = 0) {
      global $DB;

      if (!isset(self::getConfigTypes()[$type])) {
         return __('Unknown type. Valid types: LIBS, LIBXML, STYLE, STYLEFILE.', 'archimapplus');
      }
      if (!PluginArchimapAjaxguard::isValidConfig($type, $key, $value)) {
         return __('Invalid key or value for this type.', 'archimapplus');
      }
      switch ($type) {
         case 'LIBS':
            if ($key !== '') {
               return __('The key of a LIBS entry must be empty.', 'archimapplus');
            }
            if (!preg_match('/^[A-Za-z0-9_]+(;[A-Za-z0-9_]+)*$/', trim($value))) {
               return __('LIBS: use library names made of letters, digits or "_" separated by ";".', 'archimapplus');
            }
            break;
         case 'LIBXML':
            if ($key === '') {
               return __('LIBXML: the key (name of the library) is required.', 'archimapplus');
            }
            $v = trim($value);
            if (!preg_match('#^<mxlibrary>(.*)</mxlibrary>$#s', $v, $m)
                || !is_array(json_decode($m[1], true))) {
               return __('LIBXML: the value must be a valid <mxlibrary>[...]</mxlibrary> library.', 'archimapplus');
            }
            break;
         case 'STYLE':
            if ($key === '') {
               return __('STYLE: the key (name of the style sheet) is required.', 'archimapplus');
            }
            if (!self::isWellFormedXml('<mxStylesheet>' . str_replace(['<mxStylesheet>', '</mxStylesheet>'], '', $value) . '</mxStylesheet>')) {
               return __('STYLE: the value is not a well-formed XML.', 'archimapplus');
            }
            break;
      }
      if (countElementsInTable(self::getTable(), ['type' => $type, 'key' => $key, 'NOT' => ['id' => (int) $ignore_id]])) {
         return __('An entry with this type and key already exists.', 'archimapplus');
      }
      return true;
   }

   private static function isWellFormedXml($xml) {
      if (stripos($xml, '<!DOCTYPE') !== false || stripos($xml, '<!ENTITY') !== false) {
         return false;
      }
      $previous = libxml_use_internal_errors(true);
      $dom      = new \DOMDocument();
      $ok       = $dom->loadXML($xml, LIBXML_NONET);
      libxml_clear_errors();
      libxml_use_internal_errors($previous);
      return $ok;
   }

   function prepareInputForAdd($input) {
      $check = self::checkEntry((string) ($input['type'] ?? ''), (string) ($input['key'] ?? ''), (string) ($input['value'] ?? ''));
      if ($check !== true) {
         Session::addMessageAfterRedirect(htmlescape($check), false, ERROR);
         return false;
      }
      return $input;
   }

   function prepareInputForUpdate($input) {
      $type  = (string) ($input['type'] ?? $this->fields['type']);
      $key   = (string) ($input['key'] ?? $this->fields['key']);
      $value = (string) ($input['value'] ?? $this->fields['value']);
      $check = self::checkEntry($type, $key, $value, $this->fields['id']);
      if ($check !== true) {
         Session::addMessageAfterRedirect(htmlescape($check), false, ERROR);
         return false;
      }
      return $input;
   }

   //define header form
   function defineTabs($options=[]) {

      $ong = [];
      $this->addDefaultFormTab($ong);
//      $this->addStandardTab('PluginArchimapConfig', $ong, $options);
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

      $this->initForm($ID, $options);
      $this->showFormHeader($options);

      $types = self::getConfigTypes();
      $type  = $this->fields['type'] ?? '';
      if (!isset($types[$type])) {
         $type = $ID > 0 ? $type : 'LIBXML';
      }
      $rand = mt_rand();

      echo "<tr class='tab_bg_1'>";
      echo "<td>".__('Type')."</td>";
      echo "<td>";
      $options_types = [];
      foreach ($types as $code => $def) {
         $options_types[$code] = $code . ' - ' . $def['label'];
      }
      if ($type !== '' && !isset($options_types[$type])) {
         $options_types[$type] = $type;
      }
      Dropdown::showFromArray('type', $options_types, ['value' => $type, 'rand' => $rand, 'width' => '100%']);
      echo "</td>";
      echo "<td><label for='key$rand'>".__('Key')."</label></td>";
      echo "<td>";
      echo Html::input('key', ['value' => $this->fields['key'] ?? '', 'id' => "key$rand", 'class' => 'form-control']);
      echo "</td>";
      echo "</tr>";

      // contextual help, refreshed when the type changes
      echo "<tr class='tab_bg_1'>";
      echo "<td></td>";
      echo "<td colspan='3'><div id='archimap_help$rand' class='text-muted'></div></td>";
      echo "</tr>";

      echo "<tr class='tab_bg_1'>";
      echo "<td><label for='value$rand'>".__('Value', 'archimapplus')."</label></td>";
      echo "<td colspan='3'>";
      echo "<div id='archimap_file$rand' class='mb-2'>";
      echo "<label for='archimap_filein$rand' class='form-label'>".__('Load the value from a file', 'archimapplus')."</label> ";
      echo "<input type='file' id='archimap_filein$rand' class='form-control form-control-sm' accept='.xml,.txt,.mxlibrary,text/xml,text/plain'>";
      echo "</div>";
      echo "<textarea id='value$rand' name='value' rows='16' class='form-control' style='width:100%; font-family:monospace; white-space:pre; overflow:auto' spellcheck='false'>"
         . htmlescape($this->fields['value'] ?? '') . "</textarea>";
      echo "</td>";
      echo "</tr>";

      $help = [];
      foreach ($types as $code => $def) {
         $help[$code] = ['help' => $def['help'], 'key' => $def['key'], 'file' => $def['file']];
      }
      $js = "$(function() {
         var help = " . json_encode($help, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ";
         var sel = $('#value$rand').closest('form').find('select[name=type]');
         var refresh = function() {
            var d = help[sel.val()] || {help: '', key: '', file: false};
            $('#archimap_help$rand').text(d.help + (d.key ? ' ' + d.key : ''));
            $('#archimap_file$rand').toggle(!!d.file);
         };
         sel.on('change', refresh);
         refresh();
         $('#archimap_filein$rand').on('change', function() {
            var f = this.files && this.files[0];
            if (!f) { return; }
            var reader = new FileReader();
            reader.onload = function(e) {
               $('#value$rand').val(e.target.result);
               var key = $('#key$rand');
               if (key.val() === '') { key.val(f.name.replace(/\\.[^.]*$/, '')); }
            };
            reader.readAsText(f);
         });
      });";
      echo Html::scriptBlock($js);

      $this->showFormButtons($options);

      return true;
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
            $actions['PluginArchimapConfig'.MassiveAction::CLASS_ACTION_SEPARATOR.'duplicate'] = _x('button', 'Duplicate');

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
      switch ($ma->getAction()) {
         case "duplicate" :
            $input = $ma->getInput();
            if ($item->getType() == 'PluginArchimapConfig') {
               $repeat = max(1, min(20, (int) ($input['repeat'] ?? 1)));
               foreach ($ids as $id) {
                  if (!$item->can($id, READ)) {
                     $ma->itemDone('PluginArchimapConfig', $id, MassiveAction::ACTION_NORIGHT);
                     continue;
                  }
                  $values = $item->fields;
                  $key    = $values["key"];
                  unset($values["id"]);
                  $success = false;
                  $failure = false;
                  for ($i = 1 ; $i <= $repeat ; $i++) {
                     $values["key"] = $key . " (Copy $i)";
                     if ($item->can(-1, CREATE, $values) && $item->add($values)) {
                        $success = true;
                     } else {
                        $failure = true;
                     }
                  }
                  $ma->itemDone('PluginArchimapConfig', $id, $failure && !$success ? MassiveAction::ACTION_KO : MassiveAction::ACTION_OK);
               }
            }
            return;
      }
      parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
   }
}
?>
