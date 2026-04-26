<?php
// Bootstrap file for PHPStan analysis
// This file defines constants and stubs for Dolibarr framework classes

if (!defined('DOL_DOCUMENT_ROOT')) {
    define('DOL_DOCUMENT_ROOT', __DIR__ . '/../../..');
}

if (!defined('MAIN_DB_PREFIX')) {
    define('MAIN_DB_PREFIX', 'llx_');
}

if (!defined('DOL_DATA_ROOT')) {
    define('DOL_DATA_ROOT', __DIR__ . '/../../../documents');
}

// Mock global $conf object
if (!isset($GLOBALS['conf'])) {
    $GLOBALS['conf'] = new stdClass();
    $GLOBALS['conf']->global = new stdClass();
    $GLOBALS['conf']->pharmacie_stock = new stdClass();
    $GLOBALS['conf']->pharmacie_stock->enabled = 1;
    $GLOBALS['conf']->pharmacie_stock->dir_output = DOL_DATA_ROOT . '/pharmacie_stock';
    $GLOBALS['conf']->entity = 1;
    $GLOBALS['conf']->multicompany = new stdClass();
    $GLOBALS['conf']->multicompany->enabled = 0;
    $GLOBALS['conf']->dol_no_mouse_hover = 0;
}

// Mock global $langs object
if (!isset($GLOBALS['langs'])) {
    $GLOBALS['langs'] = new class {
        public function load($key): void {}
        public function trans($key, $param1 = '', $param2 = '', $param3 = '') { return $key; }
        public function transnoentitiesnoconv($key) { return $key; }
        public function transnoentities($key) { return $key; }
    };
}

// Mock global $user object
if (!isset($GLOBALS['user'])) {
    $GLOBALS['user'] = new stdClass();
    $GLOBALS['user']->rights = new stdClass();
    $GLOBALS['user']->rights->pharmacie_stock = new stdClass();
    $GLOBALS['user']->rights->pharmacie_stock->read = 1;
    $GLOBALS['user']->rights->pharmacie_stock->write = 1;
    $GLOBALS['user']->rights->pharmacie_stock->delete = 1;
    $GLOBALS['user']->rights->pharmacie_stock->lot = new stdClass();
    $GLOBALS['user']->rights->pharmacie_stock->lot->read = 1;
    $GLOBALS['user']->rights->pharmacie_stock->location = new stdClass();
    $GLOBALS['user']->rights->pharmacie_stock->location->read = 1;
}

// Include Dolibarr core classes if they exist
$coreClassFile = DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';
if (file_exists($coreClassFile)) {
    require_once $coreClassFile;
} else {
    // Define minimal stub classes for analysis
    class CommonObject {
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
        
        public function __construct(public $db)
        {
        }
        public function createCommon(User $user, $notrigger = false): int { return 0; }
        public function fetchCommon($id, $ref = null): int { return 0; }
        public function updateCommon(User $user, $notrigger = false): int { return 0; }
        public function deleteCommon(User $user, $notrigger = false, $forcechilddeletion = 0): int { return 0; }
        public function setVarsFromFetchObj($obj) {}
        public function getFieldList($alias = 't'): string { return '*'; }
        public function call_trigger($triggerName, User $user): int { return 0; }
        public function getNextNumRef(): string { return ''; }
        public function setStatusCommon(User $user, $status, $notrigger = 0, $triggercode = ''): int { return 0; }
        public function copy_linked_contact($object, $type): int { return 0; }
        public function fetchLines(): int { return 0; }
        public function getLibStatut($mode = 0): string { return ''; }
        public function info($id) {}
        public function initAsSpecimen() {}
        public function getNomUrl($withpicto = 0, $option = '', $maxlength = 0, $notooltip = 0, $save_lastsearch_value = -1): string { return ''; }
        public function getTooltipContentArray($params): array { return []; }
    }
}

$coreModuleFile = DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';
if (file_exists($coreModuleFile)) {
    require_once $coreModuleFile;
} else {
    class DolibarrModules {
        public $numero;
        public $rights_class;
        public $family;
        public $module_position;
        public $name;
        public $description;
        public $descriptionlong;
        public $editor_name;
        public $editor_url;
        public $version;
        public $const_name;
        public $picto;
        public $module_parts = [];
        public $dirs = [];
        public $config_page_url = [];
        public $hidden = false;
        public $depends = [];
        public $requiredby = [];
        public $conflictwith = [];
        public $langfiles = [];
        public $need_dolibarr_version = [];
        public $enabled = '';
        public $const = [];
        public $tabs = [];
        public $dictionaries = [];
        public $boxes = [];
        public $cronjobs = [];
        public $rights = [];
        public $menu = [];
        public $export_code = [];
        public $export_label = [];
        public $export_icon = [];
        public $export_sql_start = [];
        public $export_sql_end = [];
        public $export_permission = [];
        public $export_fields_array = [];
        public $export_TypeFields_array = [];
        public $export_entities_array = [];
        public $export_special_array = [];
        
        public function __construct(public $db)
        {
        }
        public function _init($sql = [], $options = ''): int { return 1; }
        public function _remove($sql = [], $options = ''): int { return 1; }
        public function _load_tables($reldir = ''): int { return 0; }
        public function run_sql($sqlfile, $silent = 1, $oldsuffix = '', $newsuffix = '', $entity = null, $usesavepoint = 1, $handler = '', $database = ''): int { return 0; }
    }
}

// Define DoliDB stub
if (!class_exists('DoliDB')) {
    class DoliDB {
        public function query($sql): bool { return false; }
        public function fetch_object($resql): null { return null; }
        public function fetch_array($resql): array { return []; }
        public function num_rows($resql): int { return 0; }
        public function lasterror(): string { return ''; }
        public function escape($string): string { return addslashes($string); }
        public function jdate($string): int { return 0; }
        public function idate($timestamp): string { return date('Y-m-d H:i:s', $timestamp); }
        public function begin(): bool { return true; }
        public function commit(): bool { return true; }
        public function rollback(): bool { return true; }
        public function order($sortfield, $sortorder = ''): string { return ''; }
        public function plimit($limit = 0, $offset = 0): string { return ''; }
        public function free($resql) {}
    }
}

// Define User stub
if (!class_exists('User')) {
    class User {
        public $id;
        /**
         * @var \stdClass
         */
        public $rights;
        public function __construct()
        {
            $this->rights = new stdClass();
        }
        public function fetch($id, $login = '', $sid = '', $loadpersonalconf = 0, $entity = -1): int { return 1; }
    }
}

// Define ExtraFields stub
if (!class_exists('ExtraFields')) {
    class ExtraFields {
        public function addExtraField($attrname, $label, $type, $pos, $size, $elementtype, $unique = 0, $required = 0, $default_value = '', $param = '', $alwayseditable = 0, $perms = '', $list = '-1', $help = '', $computed = '', $entity = '', $langfile = '', $enabled = '1'): int { return 1; }
        public function delete($attrname, $elementtype = 'member'): int { return 1; }
        public function fetch_name_optionals_label($elementtype, $forceload = false): array { return []; }
        public $attributes = [];
    }
}

// Define Form stub
if (!class_exists('Form')) {
    class Form {
        public function select_date($set_time = '', $prefix = 're', $h = 0, $m = 0, $empty = 0, $form_name = "", $d = 1, $addnowlink = 0, $nooutput = 0, $disabled = 0, $fullday = 0, $addplusone = 0, $adddateof = 0, $openinghours = '', $stepminutes = 5, $labeladddateof = ''): string { return ''; }
    }
}

// Helper functions for PHPStan
if (!function_exists('dol_syslog')) {
    function dol_syslog($message, $level = LOG_INFO, $ident = 0, $suffixinfilename = ''): void {}
}
if (!function_exists('img_picto')) {
    function img_picto($alt, $picto, $moreatt = '', $pictoisfullpath = false, $pathalt = -1, $notitle = 0): string { return ''; }
}
if (!function_exists('img_object')) {
    function img_object($alt, $picto, $moreatt = '', $pictoisfullpath = false, $pathalt = -1, $notitle = 0): string { return ''; }
}
if (!function_exists('dolGetStatus')) {
    function dolGetStatus($statusLabel, $statusLabelShort, $html, $statusType, $displayMode = 0, $url = ''): string { return ''; }
}
if (!function_exists('dol_buildpath')) {
    function dol_buildpath($path, $type = 0) { return $path; }
}
if (!function_exists('dol_sanitizeFileName')) {
    function dol_sanitizeFileName($str): string|array|null { return preg_replace('/[^a-zA-Z0-9_.-]/', '', $str); }
}
if (!function_exists('dol_escape_htmltag')) {
    function dol_escape_htmltag($stringtoencode, $mode = 0, $noencodearrayofallowedtags = ''): string { return htmlspecialchars($stringtoencode); }
}
if (!function_exists('dol_now')) {
    function dol_now(): int { return time(); }
}
if (!function_exists('dol_time_plus_duree')) {
    function dol_time_plus_duree($time, string $duration_value, string $duration_unit): int|false { return strtotime('+' . $duration_value . ' ' . $duration_unit, $time); }
}
if (!function_exists('dol_print_date')) {
    function dol_print_date($time, $format = 'day', $tzoutput = 'auto', $outputlangs = '', $encodetooutput = false): string { return date('Y-m-d', $time); }
}
if (!function_exists('dol_include_once')) {
    function dol_include_once(string $relpath, $classname = '') { return include_once DOL_DOCUMENT_ROOT . '/' . $relpath; }
}
if (!function_exists('GETPOST')) {
    function GETPOST($paramname, $check = 'none', $method = 0, $filter = null, $options = null): string { return ''; }
}
if (!function_exists('GETPOSTISSET')) {
    function GETPOSTISSET($paramname): bool { return isset($_POST[$paramname]) || isset($_GET[$paramname]); }
}
if (!function_exists('dol_print_error')) {
    function dol_print_error($db, $error = ''): void { echo "Error: $error\n"; }
}
if (!function_exists('dol_trunc')) {
    function dol_trunc($string, $size = 40, $trunc = 'right', $stringencoding = 'UTF-8', $nodot = 0): string { return substr($string, 0, $size); }
}
if (!function_exists('isModEnabled')) {
    function isModEnabled($module): bool { return true; }
}
if (!function_exists('getEntity')) {
    function getEntity($element, $shared = 1, $currentobject = null): string { return '1'; }
}
