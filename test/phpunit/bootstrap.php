<?php
/**
 * Bootstrap for PHPUnit tests - Simplified version
 */

if (!defined('DOL_DOCUMENT_ROOT')) {
    define('DOL_DOCUMENT_ROOT', dirname(__DIR__) . '/../../..' );
}

if (!defined('MAIN_DB_PREFIX')) {
    define('MAIN_DB_PREFIX', 'llx_');
}

if (!defined('DOL_DATA_ROOT')) {
    define('DOL_DATA_ROOT', dirname(__DIR__) . '/../../../../documents');
}

// Simple autoloader
spl_autoload_register(function ($class) {
    $paths = [
        DOL_DOCUMENT_ROOT . '/custom/pharmacie_stock/class/' . strtolower($class) . '.class.php',
        DOL_DOCUMENT_ROOT . '/custom/pharmacie_stock/class/' . $class . '.class.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

// Define stub classes for Dolibarr framework
if (!class_exists('DoliDB')) {
    class DoliDB {
        public function query($sql) { return true; }
        public function fetch_object($resql) { return null; }
        public function fetch_array($resql) { return []; }
        public function num_rows($resql) { return 0; }
        public function lasterror() { return ''; }
        public function escape($string) { return addslashes($string); }
        public function jdate($string) { return 0; }
        public function idate($timestamp) { return date('Y-m-d H:i:s', $timestamp); }
        public function begin() { return true; }
        public function commit() { return true; }
        public function rollback() { return true; }
        public function order($sortfield, $sortorder = '') { return ''; }
        public function plimit($limit = 0, $offset = 0) { return ''; }
        public function free($resql) {}
        public function last_insert_id($tab, $idfield = 'rowid') { return 1; }
    }
}

if (!class_exists('User')) {
    class User {
        public $id;
        public $rights;
        public function __construct($db) { $this->rights = new stdClass(); }
        public function fetch($id, $login = '', $sid = '', $loadpersonalconf = 0, $entity = -1) { return 1; }
    }
}

if (!class_exists('CommonObject')) {
    class CommonObject {
        public $db;
        public $id;
        public $ref;
        public $error;
        public $errors = [];
        public $table_element;
        public $element;
        public $ismultientitymanaged = 0;
        public $isextrafieldmanaged = 0;
        public $picto = '';
        public $label;
        public $array_options = [];
        public $context = [];
        public $status;
        public $fields = [];
        
        public function __construct($db) { $this->db = $db; }
        public function createCommon(User $user, $notrigger = false) { return 1; }
        public function fetchCommon($id, $ref = null) { 
            // Simulate loading from database by reading mock result
            if ($this->db) {
                $sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element." WHERE rowid = ".((int) $id);
                $resql = $this->db->query($sql);
                if ($resql) {
                    $obj = $this->db->fetch_object($resql);
                    if ($obj) {
                        $this->setVarsFromFetchObj($obj);
                        return 1;
                    }
                }
            }
            return 1; 
        }
        public function updateCommon(User $user, $notrigger = false) { return 1; }
        public function deleteCommon(User $user, $notrigger = false, $forcechilddeletion = 0) { return 1; }
        public function setVarsFromFetchObj($obj) {
            foreach (get_object_vars($obj) as $key => $value) {
                if ($key != 'rowid') {
                    $this->$key = $value;
                } else {
                    $this->id = $value;
                }
            }
        }
        public function getFieldList($alias = 't') { return $alias.'.*'; }
        public function call_trigger($triggerName, User $user) { return 0; }
        public function getNextNumRef() { return ''; }
        public function setStatusCommon(User $user, $status, $notrigger = 0, $triggercode = '') { return 1; }
        public function copy_linked_contact($object, $type) { return 0; }
        public function fetchLines() { return 0; }
        public function getLibStatut($mode = 0) { return ''; }
        public function info($id) {}
        public function initAsSpecimen() {}
        public function getNomUrl($withpicto = 0, $option = '', $maxlength = 0, $notooltip = 0, $save_lastsearch_value = -1) { return ''; }
        public function getTooltipContentArray($params) { return []; }
    }
}

// Define global $langs properly for tests
if (!isset($GLOBALS['langs'])) {
    $GLOBALS['langs'] = new class {
        public function load($key) {}
        public function trans($key, $param1 = '', $param2 = '', $param3 = '') { return $key; }
        public function transnoentitiesnoconv($key) { return $key; }
        public function transnoentities($key) { return $key; }
    };
}

// Helper functions
if (!function_exists('dol_syslog')) {
    function dol_syslog($message, $level = LOG_INFO, $ident = 0, $suffixinfilename = '') {}
}
if (!function_exists('img_picto')) {
    function img_picto($alt, $picto, $moreatt = '', $pictoisfullpath = false, $pathalt = -1, $notitle = 0) { return ''; }
}
if (!function_exists('img_object')) {
    function img_object($alt, $picto, $moreatt = '', $pictoisfullpath = false, $pathalt = -1, $notitle = 0) { return ''; }
}
if (!function_exists('dolGetStatus')) {
    function dolGetStatus($statusLabel, $statusLabelShort, $html, $statusType, $displayMode = 0, $url = '') { return $statusLabel; }
}
if (!function_exists('dol_buildpath')) {
    function dol_buildpath($path, $type = 0) { return $path; }
}
if (!function_exists('dol_sanitizeFileName')) {
    function dol_sanitizeFileName($str) { return preg_replace('/[^a-zA-Z0-9_.-]/', '', $str); }
}
if (!function_exists('dol_escape_htmltag')) {
    function dol_escape_htmltag($stringtoencode, $mode = 0, $noencodearrayofallowedtags = '') { return htmlspecialchars($stringtoencode); }
}
if (!function_exists('dol_now')) {
    function dol_now() { return time(); }
}
if (!function_exists('dol_time_plus_duree')) {
    function dol_time_plus_duree($time, $duration_value, $duration_unit) { return strtotime('+' . $duration_value . ' ' . $duration_unit, $time); }
}
if (!function_exists('dol_print_date')) {
    function dol_print_date($time, $format = 'day', $tzoutput = 'auto', $outputlangs = '', $encodetooutput = false) { return date('Y-m-d', $time); }
}
if (!function_exists('GETPOST')) {
    function GETPOST($paramname, $check = 'none', $method = 0, $filter = null, $options = null) { return ''; }
}
if (!function_exists('GETPOSTISSET')) {
    function GETPOSTISSET($paramname) { return isset($_POST[$paramname]) || isset($_GET[$paramname]); }
}
if (!function_exists('dol_print_error')) {
    function dol_print_error($db, $error = '') { echo "Error: $error\n"; }
}
if (!function_exists('dol_trunc')) {
    function dol_trunc($string, $size = 40, $trunc = 'right', $stringencoding = 'UTF-8', $nodot = 0) { return substr($string, 0, $size); }
}
if (!function_exists('isModEnabled')) {
    function isModEnabled($module) { return true; }
}
if (!function_exists('getEntity')) {
    function getEntity($element, $shared = 1, $currentobject = null) { return '1'; }
}
if (!function_exists('dol_include_once')) {
    function dol_include_once($relpath, $classname = '') { return true; }
}

// Load classes to test
require_once DOL_DOCUMENT_ROOT . '/custom/pharmacie_stock/class/pharmalot.class.php';
require_once DOL_DOCUMENT_ROOT . '/custom/pharmacie_stock/class/pharmalocation.class.php';
