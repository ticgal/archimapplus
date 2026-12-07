<?php


/**
 * ---------------------------------------------------------------------
 * GLPI - Gestionnaire Libre de Parc Informatique
 * Copyright (C) 2015-2020 Teclib' and contributors.
 *
 * http://glpi-project.org
 *
 * based on GLPI - Gestionnaire Libre de Parc Informatique
 * Copyright (C) 2021 by Eric Feron.
 *
 * ---------------------------------------------------------------------
 *
 * LICENSE
 *
 * This file is part of GLPI.
 *
 * GLPI is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * GLPI is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with GLPI. If not, see <http://www.gnu.org/licenses/>.
 * ---------------------------------------------------------------------
 */

PluginArchimapAjaxguard::checkUpdate();

// Images can only be saved in the images folder of the editor
if (($_GET['dir'] ?? '') !== 'images') {
   PluginArchimapAjaxguard::deny("invalid 'dir' parameter in POST request 'putfile'");
}
$filename = rawurldecode((string) ($_GET['filename'] ?? ''));
if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9 _()-]{0,99}$/', $filename)) {
   PluginArchimapAjaxguard::deny("invalid 'filename' parameter in POST request 'putfile'");
}
$extension = strtolower(preg_replace("/[^a-zA-Z]+/", "", rawurldecode((string) ($_GET['extension'] ?? ''))));
if (!in_array($extension, ['jpg', 'jpeg', 'gif', 'png'], true)) {
   PluginArchimapAjaxguard::deny("invalid 'extension' parameter in POST request 'putfile'");
}
$data = file_get_contents('php://input');
if (!is_string($data) || strlen($data) > 8000000 || !preg_match('/^data:image\/(\w+);base64,/', $data, $type)) {
   PluginArchimapAjaxguard::deny("POST body 'putfile' did not match with image data");
}
$type = strtolower($type[1]);
if (!in_array($type, ['jpg', 'jpeg', 'gif', 'png'], true)) {
   PluginArchimapAjaxguard::deny("invalid image type in POST body 'putfile'");
}
$data = base64_decode(str_replace(' ', '+', substr($data, strpos($data, ',') + 1)), true);
// the content must really be an image of the declared kind
$info  = $data === false ? false : @getimagesizefromstring($data);
$mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'png' => 'image/png'];
if ($info === false || $info['mime'] !== $mimes[$type]) {
   PluginArchimapAjaxguard::deny("POST body 'putfile' is not a valid image");
}

$target = Plugin::getPhpDir("archimapplus") . '/public/drawio-integration/images/' . $filename . '.' . $extension;
if (file_put_contents($target, $data) === false) {
   http_response_code(500);
} else {
   http_response_code(200);
   Toolbox::logInFile('putfile', $filename . '.' . $extension . " saved\n");
}
