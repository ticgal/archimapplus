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

if (!defined('GLPI_ROOT')) {
   die("Sorry. You can't access directly to this file");
}

class PluginArchimapDiagram extends CommonDBChild {

   public static string $rightname = "plugin_archimap";

   // From CommonDBChild
   public static string $itemtype = 'PluginArchimapGraph';
   public static string $items_id = 'plugin_archimap_graph_id';

   static function getTypeName($nb=0) {

      return _n('Drawing Pane','Drawing Pane',$nb, 'archimapplus');
   }

   function getTabNameForItem(CommonGLPI $item, $withtemplate=0) {

      if ($item->getType()=='PluginArchimapGraph') {
         return self::createTabEntry(self::getTypeName(2), 0, null, 'ti ti-pencil');
      }
      return '';
   }
   
   static function displayTabContentForItem(CommonGLPI $item, $tabnum=1, $withtemplate=0) {
      global $CFG_GLPI;

      if ($item->getType()=='PluginArchimapGraph') {
         $self = new self();

//         $self->showDiagrams($item);
         $self->showForm($item);
      }
      return true;
   }

   function post_getEmpty () {
//      $this->fields["port"]='0';
   }

   function prepareInputForAdd($input) {
      // Not attached to reference -> not added
      if (!isset($input['plugin_archimap_graph_id'])
            || $input['plugin_archimap_graph_id'] <= 0) {
         return false;
      }
      return $input;
   }

   function showForm ($ID, $options=[]) {
      global $DB,$CFG_GLPI;

      if (!$this->canView()) return false;

//		$this->initForm($ID, $options);
//		$this->showFormHeader($options);
//      echo "<tr><td>graph content</td><td>";
		echo Html::input("diagramid",['value' => $ID->fields['id'], 'id' => "diagramid", 'size' => "20", 'type' => "hidden"]);
		echo Html::input("name",['value' => $ID->fields['name'], 'id' => "name", 'size' => "50", 'type' => "hidden"]);
		echo Html::input("graph",['value' => $ID->fields['graph'], 'id' => "graph", 'size' => "100", 'type' => "hidden"]);
//      echo "</td></tr>";
//		get list of file names in drawio-integration/libraries to upload custom libraries
		$customlibs = [];
		$customlibslist = glob(Plugin::getPhpDir("archimapplus").'/public/drawio-integration/libraries/*.xml');
		if ($customlibslist) {
			foreach ($customlibslist as $filename) 
			{	$p = pathinfo($filename);
				$customlibs[] = $p['filename'];
			}
		}

//		echo "<script type=\"text/javascript\">$('*[class^=\"ge\"]').css('display', 'inherit');</script>\n";
//		create a "user" javascript object for passing GLPI user name, role and language
		echo "<script>if (typeof module === 'object') {window.module = module; module = undefined;}</script>\n"; // to solve error message "jQuery is not defined" (cfr https://stackoverflow.com/questions/45741173/jquery-is-not-defined-within-jquery-ui)
		$json_flags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
		echo "<script type=\"text/javascript\">window.plugin_rootdir = ".json_encode(Plugin::getPhpDir("archimapplus"), $json_flags).";</script>\n"; // plugin's root dir
		// "user" javascript object: name, role (active profile) and language. No API token is sent to the browser.
		$user = ['name' => $_SESSION['glpiname'] ?? '', 'role' => $_SESSION['glpiactiveprofile']['name'] ?? '', 'language' => $_SESSION['glpilanguage'] ?? ''];
		echo "<script type=\"text/javascript\">var user = ".json_encode($user, $json_flags).";</script>\n";
//		create a "customlibs" javascript object for passing an array of custom libraries
		echo "<script type=\"text/javascript\">var customlibs = ".json_encode($customlibs).";</script>\n"; // get list of file names in drawio-integration/libraries to upload custom libraries
		echo "<div class=\"geEditor\" style=\"position:relative;width:100%;overflow;cursor:default;margin-left:auto;margin-right:auto;\">\n";
		echo "<link rel=\"stylesheet\" type=\"text/css\" href=\"../public/drawio/src/main/webapp/styles/grapheditor.css?v=".PLUGIN_ARCHIMAP_VERSION."\">\n";

		echo "<script type=\"text/javascript\" src=\"../public/grapheditorhead.js?v=".PLUGIN_ARCHIMAP_VERSION."\"></script>\n";
		echo "<div><p>Please ensure JavaScript is enabled.</p><button type=\"button\" onclick=\"hideGlpi();showDrawio()\">".__('Load diagram', 'archimapplus')."</button></div>\n";
//		echo "<script type=\"text/javascript\" src=\"../drawio/src/main/webapp/js/log4javascript/log4javascript.js\"></script>\n";
		echo "<script type=\"text/javascript\" src=\"../public/drawio-integration/diagram-editor.js?v=".PLUGIN_ARCHIMAP_VERSION."\"></script>\n";
		echo "<script type=\"text/javascript\" src=\"../public/grapheditorbody.js?v=".PLUGIN_ARCHIMAP_VERSION."\"></script>\n";
		echo "</div>\n";



//      $options['candel'] = false;
//      $this->showFormButtons($options);

      return true;
   }

}

?>
