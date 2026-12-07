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

/**
 * Access control and SQL-fragment validation shared by the drawio ajax endpoints.
 *
 * The drawio shapes carry their own query definition (table, columns, joins,
 * criteria, order) and the browser sends it to the server. Nothing coming from
 * the browser is ever concatenated into SQL as is: every fragment is tokenized
 * against a whitelist and re-emitted from validated identifiers, quoted
 * literals and a fixed set of keywords.
 */
class PluginArchimapAjaxguard {

   /** Tables that no diagram shape may read (credentials, tokens, config, sessions...). */
   const BLOCKED_TABLES = '/^glpi_(users|useremails|authldaps|authldapreplicates|authmails|apiclients|configs|'
      . 'oauth\w*|mailcollectors|snmpcredentials|certificates|queuednotification\w*|notificationtargets|'
      . 'profiles\w*|profilerights|crontasks\w*|plugins|logs|events|savedsearches\w*|dashboards\w*|'
      . 'sessions|rememberme\w*|personal\w*|sharetokens|usertokens|(ticket|change|problem|project)costs|knowbaseitems\w*|\w*templates?\w*|webhooks\w*|plugin_\w*configs?)$/';

   /** Tables without entities_id that are harmless to read (link tables of dropdown data). */
   const ENTITYLESS_TABLES = ['glpi_items_operatingsystems'];

   /** Maximum length of an SQL fragment sent by the browser, and number of cells per request. */
   const MAX_FRAGMENT = 20000;
   const MAX_CELLS    = 500;

   const JOIN_START = ['LEFT', 'INNER', 'JOIN'];

   /** SQL words that can never be a column or table name in a shape definition. */
   const RESERVED_WORDS = ['SELECT', 'FROM', 'UNION', 'WHERE', 'INSERT', 'UPDATE', 'DELETE', 'DROP', 'ALTER',
      'CREATE', 'GROUP', 'HAVING', 'LIMIT', 'INTO', 'OUTFILE', 'DUMPFILE', 'LOAD_FILE', 'SET', 'EXISTS',
      'CASE', 'WHEN', 'THEN', 'ELSE', 'END', 'PROCEDURE', 'FOR', 'SLEEP', 'BENCHMARK'];

   const CONDITION_KEYWORDS = ['AND', 'OR', 'NOT', 'LIKE', 'IN', 'IS', 'NULL', 'TRUE', 'FALSE'];

   // ---------------------------------------------------------------- access

   /** Central interface and read right on the diagrams. */
   static function checkRead() {
      Session::checkLoginUser();
      Session::checkCentralAccess();
      Session::checkRight('plugin_archimap', READ);
   }

   /** Central interface and update right on the diagrams (editing). */
   static function checkUpdate() {
      Session::checkLoginUser();
      Session::checkCentralAccess();
      Session::checkRight('plugin_archimap', UPDATE);
   }

   /** Central interface and update right on the plugin configuration. */
   static function checkConfig() {
      Session::checkLoginUser();
      Session::checkCentralAccess();
      Session::checkRight('plugin_archimap_configuration', UPDATE);
      if (!\Glpi\Security\ReAuth\ReAuthManager::getInstance()->isReAuthenticated()) {
         self::deny('Re-authentication required: open the plugin configuration page first', 403);
      }
   }

   /**
    * Stops the request with a JSON error.
    *
    * @param string $message error message
    * @param int    $code    HTTP status code
    */
   static function deny($message = 'Bad request', $code = 400) {
      http_response_code($code);
      header('Content-Type: application/json; charset=UTF-8');
      echo json_encode(['error' => $message]);
      exit;
   }

   /** Reads the JSON body of the request as an array (empty array when absent or invalid). */
   static function jsonBody() {
      $raw = file_get_contents('php://input');
      if (!is_string($raw) || trim($raw) === '') {
         return [];
      }
      $data = json_decode($raw, true);
      return is_array($data) ? $data : [];
   }

   // ---------------------------------------------------------- configuration

   /** Types of entries of glpi_plugin_archimap_configs and the check applied to their key/value. */
   const CONFIG_TYPES = ['LIBS', 'LIBXML', 'STYLE', 'STYLEFILE'];

   /** File names accepted in the STYLEFILE entries (a file of public/drawio-integration/styles). */
   const STYLE_FILE_NAME = '/^[A-Za-z0-9_-]{1,64}\.xml$/';

   /**
    * Validates an entry of the plugin configuration table.
    *
    * @return bool
    */
   static function isValidConfig($type, $key, $value) {
      if (!in_array($type, self::CONFIG_TYPES, true) || strlen($key) > 255 || strlen($value) > 4000000) {
         return false;
      }
      if ($type === 'STYLEFILE') {
         return in_array($key, ['SOURCE', 'DESTINATION'], true)
            && preg_match(self::STYLE_FILE_NAME, $value) === 1;
      }
      return true;
   }

   // ---------------------------------------------------------- identifiers

   /** @return bool */
   static function isIdentifier($name) {
      return is_string($name) && preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name) === 1;
   }

   /**
    * Validates a table name (existing, not blocked) and returns it in lower case.
    * Stops the request when it is not acceptable.
    */
   static function table($name) {
      global $DB;
      if (!is_string($name)) {
         self::deny('Invalid table');
      }
      $name = strtolower(trim($name));
      if (!preg_match('/^glpi_[a-z0-9_]{1,59}$/', $name) || preg_match(self::BLOCKED_TABLES, $name)) {
         self::deny('Table not allowed');
      }
      if (!$DB->tableExists($name)) {
         self::deny('Unknown table');
      }
      if (!self::isReadable($name)) {
         self::deny('Table not allowed');
      }
      return $name;
   }

   /** A table alias can never look like a GLPI table (core treats some names specially, e.g. glpi_entities). */
   static function alias($name, $table = '') {
      if ($table === 'glpi_entities') {
         // core filters an aliased glpi_entities by entities_id (the parent), not by id: no alias allowed
         self::deny('Invalid table alias');
      }
      if (preg_match('/^glpi_/i', $name) || in_array(strtoupper($name), self::RESERVED_WORDS, true)) {
         self::deny('Invalid table alias');
      }
      return $name;
   }

   /** Like table(), but returns false instead of stopping the request. */
   static function tableOrFalse($name) {
      global $DB;
      if (!is_string($name)) {
         return false;
      }
      $name = strtolower(trim($name));
      if (!preg_match('/^glpi_[a-z0-9_]{1,59}$/', $name) || preg_match(self::BLOCKED_TABLES, $name)) {
         return false;
      }
      return ($DB->tableExists($name) && self::isReadable($name)) ? $name : false;
   }

   /**
    * A table can be read by a diagram shape when its rows are scoped to an entity (the restriction
    * is added to every query), or when it is a dropdown / a harmless link table. Any other table
    * without entities_id (followups, tasks, tokens...) would be readable across entities.
    * The user must also be able to view the itemtype of the table.
    */
   static function isReadable($table) {
      global $DB;
      $itemtype = getItemTypeForTable($table);
      $class    = is_string($itemtype) && class_exists($itemtype) ? new \ReflectionClass($itemtype) : null;
      if ($class !== null && $class->isAbstract()) {
         return false; // custom assets and other abstract types: no way to know the right to check
      }
      $item     = $class !== null ? getItemForItemtype($itemtype) : false;
      $dropdown = $item instanceof CommonDropdown;
      if ($item) {
         $right = $itemtype::$rightname ?? '';
         if ($right === 'dropdown') {
            // generic classification dropdowns (types, models, manufacturers...): harmless labels
         } else if ($right === '') {
            if (!$itemtype::canView()) {
               return false;
            }
         } else {
            // the right that sees every record: READ, or READALL for the types that have a per-user READMY (tickets, projects...)
            $level = defined($itemtype . '::READALL') ? constant($itemtype . '::READALL') : READ;
            // tickets, changes, problems, projects and their children: READ is READMY (own records only)
            $parents = ['ticket' => Ticket::class, 'change' => Change::class, 'problem' => Problem::class,
                        'project' => Project::class, 'projecttask' => Project::class];
            if (isset($parents[$right])) {
               $right = $parents[$right]::$rightname;
               $level = $parents[$right]::READALL;
            }
            if (!Session::haveRight($right, $level)) {
               return false;
            }
         }
      }
      return $DB->fieldExists($table, 'entities_id') || $dropdown || in_array($table, self::ENTITYLESS_TABLES, true);
   }


   /** SQL restriction on the entities of the user for a table that has an entities_id column. */
   static function entityRestriction($table, $alias = '') {
      global $DB;
      if (!$DB->fieldExists($table, 'entities_id')) {
         return '';
      }
      return PluginArchimapGraph::getEntitiesRestrictSQL('AND', $alias !== '' ? $alias : $table, '', $DB->fieldExists($table, 'is_recursive'));
   }

   // ------------------------------------------------------------ tokenizer

   /**
    * Splits an SQL fragment into tokens. Only identifiers, integers, simple quoted strings,
    * comparison operators, parentheses, commas and dots are recognised: anything else
    * (comments, semicolons, backticks, escapes, hex literals...) stops the request.
    *
    * @return array list of [type, value] with type in IDENT, NUMBER, STRING, OP
    */
   static function tokenize($sql) {
      $tokens = [];
      $length = strlen($sql);
      if ($length > self::MAX_FRAGMENT) {
         self::deny('SQL fragment too long');
      }
      $pos = 0;
      while ($pos < $length) {
         if (preg_match('/\G\s+/', $sql, $m, 0, $pos)) {
            $pos += strlen($m[0]);
         } else if (preg_match('/\G[A-Za-z_][A-Za-z0-9_]*/', $sql, $m, 0, $pos)) {
            $tokens[] = ['IDENT', $m[0]];
            $pos += strlen($m[0]);
         } else if (preg_match('/\G[0-9]+(\.[0-9]+)?/', $sql, $m, 0, $pos)) {
            $tokens[] = ['NUMBER', $m[0]];
            $pos += strlen($m[0]);
         } else if (preg_match('/\G\'([^\'\\\\\x00]*)\'/', $sql, $m, 0, $pos)) {
            $tokens[] = ['STRING', $m[1]];
            $pos += strlen($m[0]);
         } else if (preg_match('/\G(<=|>=|<>|!=|=|<|>|\(|\)|,|\.)/', $sql, $m, 0, $pos)) {
            $tokens[] = ['OP', $m[1]];
            $pos += strlen($m[1]);
         } else {
            self::deny('Unsupported SQL fragment');
         }
      }
      return $tokens;
   }

   /** Upper-case keyword for an IDENT token, or null if it is not one of $keywords. */
   private static function keyword($token, array $keywords) {
      if ($token !== null && $token[0] === 'IDENT') {
         $upper = strtoupper($token[1]);
         if (in_array($upper, $keywords, true)) {
            return $upper;
         }
      }
      return null;
   }

   /**
    * Reads a column reference (column or table.column) starting at $tokens[$i].
    *
    * @return array [sql, next index]
    */
   private static function columnRef(array $tokens, $i) {
      global $DB;
      if (!isset($tokens[$i]) || $tokens[$i][0] !== 'IDENT'
          || in_array(strtoupper($tokens[$i][1]), self::RESERVED_WORDS, true)) {
         self::deny('Invalid column');
      }
      if (isset($tokens[$i + 1]) && $tokens[$i + 1] === ['OP', '.']) {
         if (!isset($tokens[$i + 2]) || $tokens[$i + 2][0] !== 'IDENT') {
            self::deny('Invalid column');
         }
         $qualifier = $tokens[$i][1];
         if (preg_match(self::BLOCKED_TABLES, strtolower($qualifier))) {
            self::deny('Table not allowed');
         }
         return [$DB->quoteName($qualifier) . '.' . $DB->quoteName($tokens[$i + 2][1]), $i + 3];
      }
      return [$DB->quoteName($tokens[$i][1]), $i + 1];
   }

   /**
    * Validates and re-emits a boolean condition (WHERE / ON fragment).
    *
    * @param array $tokens tokens of the fragment
    *
    * @return string SQL
    */
   static function conditionFromTokens(array $tokens) {
      global $DB;
      $sql   = '';
      $depth = 0;
      $count = count($tokens);
      $i     = 0;
      while ($i < $count) {
         $token = $tokens[$i];
         $kw    = self::keyword($token, self::CONDITION_KEYWORDS);
         if ($kw !== null) {
            $sql .= ' ' . $kw;
            $i++;
         } else if ($token[0] === 'IDENT') {
            if (isset($tokens[$i + 1]) && $tokens[$i + 1] === ['OP', '(']) {
               self::deny('Functions are not allowed');
            }
            [$ref, $i] = self::columnRef($tokens, $i);
            $sql .= ' ' . $ref;
         } else if ($token[0] === 'NUMBER') {
            $sql .= ' ' . $token[1];
            $i++;
         } else if ($token[0] === 'STRING') {
            $sql .= ' ' . $DB->quote($token[1]);
            $i++;
         } else {
            if ($token[1] === '(') {
               $depth++;
            } else if ($token[1] === ')') {
               $depth--;
               if ($depth < 0) {
                  self::deny('Unbalanced parentheses');
               }
            } else if ($token[1] === '.') {
               self::deny('Invalid condition');
            }
            $sql .= ' ' . $token[1];
            $i++;
         }
      }
      if ($depth !== 0) {
         self::deny('Unbalanced parentheses');
      }
      return $sql;
   }

   /** Validates and re-emits a boolean condition given as text (empty string accepted). */
   static function condition($text) {
      if (!is_string($text) || trim($text) === '') {
         return '';
      }
      return self::conditionFromTokens(self::tokenize($text));
   }

   /**
    * Validates the extra criteria of a shape and returns " AND (...)" ready to be appended to a WHERE.
    * A leading AND is accepted (legacy shapes); a leading OR is refused. The whole fragment goes
    * between parentheses so that an OR inside it can never bypass the other restrictions.
    */
   static function criteria($text) {
      if (!is_string($text) || trim($text) === '') {
         return '';
      }
      $tokens = self::tokenize($text);
      if (self::keyword($tokens[0], ['OR']) === 'OR') {
         self::deny('Invalid criteria');
      }
      if (self::keyword($tokens[0], ['AND']) === 'AND') {
         array_shift($tokens);
      }
      if (!$tokens) {
         return '';
      }
      return ' AND (' . self::conditionFromTokens($tokens) . ')';
   }

   /**
    * Validates a list of columns ("name, glpi_x.name as alias").
    *
    * @param string $text      comma separated columns
    * @param bool   $allow_as  accept "as alias"
    * @param string $main      main table used to qualify unqualified columns ('' = leave as is)
    *
    * @return array list of ['sql' => ..., 'name' => key of the column in a result row]
    */
   static function columns($text, $allow_as = false, $main = '') {
      global $DB;
      if (!is_string($text) || trim($text) === '') {
         return [];
      }
      $tokens = self::tokenize($text);
      $count  = count($tokens);
      $result = [];
      $i      = 0;
      while ($i < $count) {
         $qualified = isset($tokens[$i + 1]) && $tokens[$i + 1] === ['OP', '.'];
         [$ref, $i] = self::columnRef($tokens, $i);
         $name = $qualified ? $tokens[$i - 1][1] : $tokens[$i - 1][1];
         if ($main !== '' && !$qualified) {
            $ref = $DB->quoteName($main) . '.' . $ref;
         }
         if (self::keyword($tokens[$i] ?? null, ['AS']) === 'AS') {
            if (!$allow_as || !isset($tokens[$i + 1]) || $tokens[$i + 1][0] !== 'IDENT') {
               self::deny('Invalid column alias');
            }
            $name = $tokens[$i + 1][1];
            $ref .= ' AS ' . $DB->quoteName($name);
            $i += 2;
         }
         $result[] = ['sql' => $ref, 'name' => $name];
         if ($i < $count) {
            if ($tokens[$i] !== ['OP', ',']) {
               self::deny('Invalid column list');
            }
            $i++;
            if ($i >= $count) {
               self::deny('Invalid column list');
            }
         }
      }
      return $result;
   }

   /**
    * Validates the joined tables ("left join t on a.x = b.y ..." or "t1, t2").
    *
    * @return string SQL, starting with a space or a comma
    */
   static function joins($text, &$extra = '') {
      global $DB;
      $extra = '';
      if (!is_string($text) || trim($text) === '') {
         return '';
      }
      $tokens = self::tokenize($text);
      $count  = count($tokens);
      $sql    = '';
      $i      = 0;

      if (self::keyword($tokens[0], self::JOIN_START) === null) {
         // list of tables: "table [alias], table [alias]"
         while ($i < $count) {
            if ($tokens[$i][0] !== 'IDENT' || self::tableOrFalse($tokens[$i][1]) === false) {
               self::deny('Table not allowed');
            }
            $real  = strtolower($tokens[$i][1]);
            $alias = '';
            $sql .= ', ' . $DB->quoteName($real);
            $i++;
            if (isset($tokens[$i]) && $tokens[$i][0] === 'IDENT') {
               if (self::keyword($tokens[$i], ['AS']) === 'AS') {
                  $i++;
               }
               if (!isset($tokens[$i]) || $tokens[$i][0] !== 'IDENT') {
                  self::deny('Invalid table alias');
               }
               $alias = self::alias($tokens[$i][1], $real);
               $sql .= ' ' . $DB->quoteName($alias);
               $i++;
            }
            $extra .= self::entityRestriction($real, $alias);
            if ($i < $count) {
               if ($tokens[$i] !== ['OP', ',']) {
                  self::deny('Invalid table list');
               }
               $i++;
            }
         }
         return $sql;
      }

      while ($i < $count) {
         $type = '';
         $kw   = self::keyword($tokens[$i], ['LEFT', 'INNER']);
         if ($kw !== null) {
            $type = $kw . ' ';
            $i++;
            if (self::keyword($tokens[$i] ?? null, ['OUTER']) === 'OUTER') {
               $i++;
            }
         }
         if (self::keyword($tokens[$i] ?? null, ['JOIN']) !== 'JOIN') {
            self::deny('Invalid join');
         }
         $i++;
         if (!isset($tokens[$i]) || $tokens[$i][0] !== 'IDENT' || self::tableOrFalse($tokens[$i][1]) === false) {
            self::deny('Table not allowed');
         }
         $real  = strtolower($tokens[$i][1]);
         $alias = '';
         $join  = $type . 'JOIN ' . $DB->quoteName($real);
         $i++;
         if (isset($tokens[$i]) && self::keyword($tokens[$i], ['ON']) === null) {
            if (self::keyword($tokens[$i], ['AS']) === 'AS') {
               $i++;
            }
            if (!isset($tokens[$i]) || $tokens[$i][0] !== 'IDENT') {
               self::deny('Invalid table alias');
            }
            $alias = self::alias($tokens[$i][1], $real);
            $join .= ' ' . $DB->quoteName($alias);
            $i++;
         }
         if (self::keyword($tokens[$i] ?? null, ['ON']) !== 'ON') {
            self::deny('Invalid join');
         }
         $i++;
         $slice = [];
         while ($i < $count && self::keyword($tokens[$i], self::JOIN_START) === null) {
            $slice[] = $tokens[$i];
            $i++;
         }
         if (!$slice) {
            self::deny('Invalid join');
         }
         $sql .= ' ' . $join . ' ON (' . self::conditionFromTokens($slice) . ')' . self::entityRestriction($real, $alias);
      }
      return $sql;
   }

   /** Validates an order criteria ("[ORDER BY] glpi_x.name [ASC|DESC], ..."). */
   static function orderBy($text) {
      if (!is_string($text) || trim($text) === '') {
         return '';
      }
      $tokens = self::tokenize($text);
      $count  = count($tokens);
      $i      = 0;
      if (self::keyword($tokens[0], ['ORDER']) === 'ORDER') {
         if (self::keyword($tokens[1] ?? null, ['BY']) !== 'BY') {
            self::deny('Invalid order');
         }
         $i = 2;
      }
      $parts = [];
      while ($i < $count) {
         [$ref, $i] = self::columnRef($tokens, $i);
         $direction = self::keyword($tokens[$i] ?? null, ['ASC', 'DESC']);
         if ($direction !== null) {
            $ref .= ' ' . $direction;
            $i++;
         }
         $parts[] = $ref;
         if ($i < $count) {
            if ($tokens[$i] !== ['OP', ',']) {
               self::deny('Invalid order');
            }
            $i++;
         }
      }
      return $parts ? ' ORDER BY ' . implode(', ', $parts) : '';
   }
}
