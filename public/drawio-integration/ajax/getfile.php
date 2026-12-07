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

PluginArchimapAjaxguard::checkRead();

// Only the image folders shipped with the plugin can be listed
$allowed = '#^/?(?:archimapplus|archimap)/public/(drawio-integration/images|drawio/src/main/webapp/img)((?:/[A-Za-z0-9 _-][A-Za-z0-9 _.-]*)*)$#';
$dir     = isset($_GET['dir']) ? (string) $_GET['dir'] : '';
if (!preg_match($allowed, $dir, $matches)) {
   PluginArchimapAjaxguard::deny("'dir' parameter is not allowed", 403);
}
$root = realpath(Plugin::getPhpDir("archimapplus") . '/public/' . $matches[1]);
$path = $root === false ? false : realpath($root . $matches[2]);
// the resolved folder must still be inside the allowed one
if ($root === false || $path === false || !is_dir($path) || ($path !== $root && strpos($path, $root . DIRECTORY_SEPARATOR) !== 0)) {
   PluginArchimapAjaxguard::deny("'dir' parameter is not allowed", 403);
}

$directories = [];
foreach (glob($path . '/*', GLOB_ONLYDIR) ?: [] as $directory) {
   $directories[] = basename($directory);
}
$filenames = [];
foreach (glob($path . '/*.{jpeg,jpg,png,gif}', GLOB_BRACE) ?: [] as $filename) {
   $filenames[] = basename($filename);
}

header('Content-Type: application/json; charset=UTF-8');
echo json_encode(["directories" => $directories, "filenames" => $filenames]);
