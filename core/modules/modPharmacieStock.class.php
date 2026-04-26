<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * 	\file       htdocs/custom/pharmacie_stock/core/modules/modPharmacieStock.class.php
 * 	\ingroup    pharmacie_stock
 * 	\brief      Description and activation file for module PharmacieStock
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT.'/core/modules/DolibarrModules.class.php';

/**
 * 	Description and activation class for module PharmacieStock
 */
class modPharmacieStock extends DolibarrModules
{
	/**
	 *   Constructor. Define names, constants, directories, boxes, permissions
	 *
	 *   @param      DoliDB		$db      Database handler
	 */
	public function __construct($db)
	{
        global $langs, $conf;

        $this->db = $db;

		// Id for module (must be unique).
		// Use here a free id (See in Home -> System information -> Dolibarr for list of used modules id).
		$this->numero = 500001;

		// Key text used to identify module (for permissions, menus, etc...)
		$this->rights_class = 'pharmacie_stock';

		// Family can be 'crm','financial','hr','projects','products','ecm','technic','other'
		// It is used to group modules in module setup page
		$this->family = "products";

		// Module position in the family
		$this->module_position = '90';

		// Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
		//$this->familyinfo = array('myownfamily' => array('position' => '01', 'label' => $langs->trans("MyOwnFamily")));

		// Module label (no space allowed), used if translation string 'ModulePharmacieStockName' not found (PharmacieStock is name of module).
		$this->name = preg_replace('/^mod/i', '', static::class);

		// Module description, used if translation string 'ModulePharmacieStockDesc' not found (PharmacieStock is name of module).
		$this->description = "Gestion avancée des stocks de pharmacie pour la Côte d'Ivoire - Lots, péremption, localisation";

		// Used only if file README.md and README-LL.md not found.
		$this->descriptionlong = "Module spécialisé pour la gestion des stocks en officine pharmaceutique en Côte d'Ivoire. Fonctionnalités : gestion des lots, dates de péremption avec alertes, localisation multi-niveaux (entrepôt/rayon/étagère/tiroir), traçabilité complète, base de données des médicaments CIP/DCI, commandes automatiques.";

		// Author
		$this->editor_name = 'Inexis Consulting';
		$this->editor_url = 'https://inexisconsulting.ci';

		// Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
		$this->version = '1.0.0';

		// Url to the file with your last numberversion of this module
		//$this->url_last_version = 'http://www.example.com/versionmodule.txt';

		// Key used in llx_const table to save module status enabled/disabled (where PHARMACIE_STOCK is value of property name of module in uppercase)
		$this->const_name = 'MAIN_MODULE_'.strtoupper($this->name);

		// Name of image file used for this module.
		// If file is in theme/yourtheme/img directory under name object_pictoname.png, use this->picto='pictoname'
		// If file is in module/img directory under name object_pictoname.png, use this->picto='pictoname@module'
		// To use a supported fa-xxx css style of font awesome, use this->picto='xxx'
		$this->picto = 'pharma@pharmacie_stock';

		// Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
		$this->module_parts = [
				'triggers' => 1,									// Set this to 1 if module has its own trigger directory (core/triggers)
				'login' => 0,									// Set this to 1 if module has its own login method file (core/login)
				'substitutions' => 1,								// Set this to 1 if module has its own substitution function file (core/substitutions)
				'menus' => 1,									// Set this to 1 if module has its own menus handler directory (core/menus)
				'theme' => 0,									// Set this to 1 if module has its own theme directory (theme)
				'tpl' => 0,										// Set this to 1 if module overwrite template dir (core/tpl)
				'barcode' => 0,									// Set this to 1 if module has its own barcode directory (core/modules/barcode)
				'models' => 0,									// Set this to 1 if module has its own models directory (core/modules/xxx)
				's css' => ['/pharmacie_stock/css/pharmacie_stock.css.php'],	// Set this to relative path of css file if module has its own css file
				'js' => ['/pharmacie_stock/js/pharmacie_stock.js.php'],		// Set this to relative path of js file if module must load a js on all pages
				'hooks' => ['data'=>['productcard', 'stockcard', 'ordersuppliercard'], 'entity'=>'0'],		// Set here all hooks context managed by module. To find available hook context, make a grep on the string 'doActions' in class Actions files inside htdocs directory. You can also set hook context 'all'
				'moduleforexternal' => 0,							// Set this to 1 if feature of module are augmented by external module that does not need its own file. Must also be set on external module itself.
			];

		// Data directories to create when module is enabled.
		// Example: this->dirs = array("/pharmacie_stock/temp","/pharmacie_stock/data");
		$this->dirs = ["/pharmacie_stock/temp", "/pharmacie_stock/import"];

		// Config pages. Put here list of php page, stored into pharmacie_stock/admin directory, to use to setup module.
		$this->config_page_url = ["setup.php@pharmacie_stock"];

		// Dependencies
		$this->hidden = false;									// A condition to hide module
		$this->depends = ["modProduct", "modStock", "modCategorie"];					// List of module class names as string that must be enabled if this module is enabled. Example: array('always'=>1,'minversion'=>'x.y.z','other modules'=>array('val1','val2'))
		$this->requiredby = [];	// List of module class names as string to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
		$this->conflictwith = [];							// List of module class names as string this module is in conflict with. Example: array('modModuleToDisable1', ...)
		$this->langfiles = ["pharmacie_stock@pharmacie_stock"];
		//$this->phpmin = array(7, 4);								// Minimum version of PHP required by module
		$this->need_dolibarr_version = [23, 0];		// Minimum version of Dolibarr required by module
		//$this->need_javascript_ajax = 0;
		$this->enabled = "isModEnabled('product')";			// Condition when module is enabled or not. Use 'isModEnabled("pharmacie_stock")' if module must be enabled when module is on.

		// Constants
		// List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
		// Example: $this->const=array(1 => array('PHARMACIE_STOCK_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
		//                             2 => array('PHARMACIE_STOCK_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
		// );
		$this->const = [
			1=>['PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS', 'chaine', '30', 'Nombre de jours avant péremption pour alerte', 1],
			2=>['PHARMACIE_STOCK_ALERT_STOCK_MIN', 'chaine', '10', 'Seuil minimum de stock pour alerte', 1],
			3=>['PHARMACIE_STOCK_USE_LOCATION', 'chaine', '1', 'Activer la gestion de la localisation', 1],
		];

		// Some keys to add into the overwriting translation tables
		/*$this->overwrite_translation = array(
			'en_US:ParentCompany'=>'Parent company or reseller',
			'fr_FR:ParentCompany'=>'Maison mère ou revendeur'
		)*/

		if (!isset($conf->pharmacie_stock) || !isset($conf->pharmacie_stock->enabled)) {
			$conf->pharmacie_stock = new stdClass();
			$conf->pharmacie_stock->enabled = 0;
		}

		// Array to add new pages in new tabs
		$this->tabs = [];
		// Example:
		// $this->tabs[] = array('data'=>'product:+tabname1:Title1:mylangfile@pharmacie_stock:$user->rights->pharmacie_stock->read:/pharmacie_stock/mynewtab1.php?id=__ID__');									// To add a new tab identified by code tabname1
		// $this->tabs[] = array('data'=>'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@pharmacie_stock:$user->rights->othermodule->read:/pharmacie_stock/mynewtab2.php?propname=__PROPNAME__',   			// To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
		// $this->tabs[] = array('data'=>'product:-tabname:NU:conditiontoremove');                                                                                                                         			// To remove an existing tab identified by code tabname
		//
		// Where objecttype can be
		// 'thirdparty'       to add a tab in third party view
		// 'intervention'     to add a tab in intervention view
		// 'order_supplier'   to add a tab in supplier order view
		// 'invoice_supplier' to add a tab in supplier invoice view
		// 'invoice'          to add a tab in customer invoice view
		// 'order'            to add a tab in customer order view
		// 'product'          to add a tab in product view
		// 'stock'            to add a tab in stock view
		// 'propal'           to add a tab in propal view
		// 'member'           to add a tab in fundation member view
		// 'contract'         to add a tab in contract view
		// 'user'             to add a tab in user view
		// 'group'            to add a tab in group view
		// 'contact'          to add a tab in contact view
		// 'categories_x'     to add a tab in category view (replace 'x' by type of category (0=product, 1=supplier, 2=customer, 3=member)
		$this->tabs[] = ['data'=>'product:+pharmalot:PharmaLots:pharmacie_stock@pharmacie_stock:$user->rights->pharmacie_stock->lot->read:/pharmacie_stock/lot.php?id=__ID__'];
		$this->tabs[] = ['data'=>'product:+pharmaloc:PharmaLocation:pharmacie_stock@pharmacie_stock:$user->rights->pharmacie_stock->location->read:/pharmacie_stock/location.php?id=__ID__'];

		// Dictionaries
		$this->dictionaries=[];
		/* Example:
		$this->dictionaries=array(
			'langs'=>'pharmacie_stock@pharmacie_stock',
			// List of tables we want to see into dictonnary editor
			'tabname'=>array(MAIN_DB_PREFIX."table1", MAIN_DB_PREFIX."table2", MAIN_DB_PREFIX."table3"),
			// Label of tables
			'tablib'=>array("Table1", "Table2", "Table3"),
			// Request to select fields
			'tabsql'=>array('SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table1 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table2 as f', 'SELECT f.rowid as rowid, f.code, f.label, f.active FROM '.MAIN_DB_PREFIX.'table3 as f'),
			// Sort order
			'tabsqlsort'=>array("label ASC", "label ASC", "label ASC"),
			// List of fields (result of select to show dictionary)
			'tabfield'=>array("code,label", "code,label", "code,label"),
			// List of fields (list of fields to edit a record)
			'tabfieldvalue'=>array("code,label", "code,label", "code,label"),
			// List of fields (list of fields for insert)
			'tabfieldinsert'=>array("code,label", "code,label", "code,label"),
			// Name of columns with primary key (try to always name it 'rowid')
			'tabrowid'=>array("rowid", "rowid", "rowid"),
			// Condition to show each dictionary
			'tabcond'=>array($conf->pharmacie_stock->enabled, $conf->pharmacie_stock->enabled, $conf->pharmacie_stock->enabled)
		);
		*/

		// Boxes/Widgets
		// Add here list of php file(s) stored in core/boxes that contains a class to show a widget.
		//$this->boxes = array(
		//    0 => array(
		//        'file' => 'pharmacie_stockwidget1.php@pharmacie_stock',
		//        'note' => 'Widget provided by PharmacieStock',
		//        'enabledbydefaulton' => 'Home',
		//    ),
		//    // ...
		//);

		// Cronjobs (List of cron jobs entries to add when module is enabled)
		// unit_frequency must be 60 for minute, 3600 for hour, 86400 for day, 604800 for week
		$this->cronjobs = [
			0 => [
				'label' => 'Alertes de péremption',
				'jobtype' => 'method',
				'class' => '/pharmacie_stock/class/pharmalot.class.php',
				'objectname' => 'PharmaLot',
				'method' => 'checkExpirationAlerts',
				'parameters' => '',
				'comment' => 'Vérifier les lots arrivant à expiration',
				'frequency' => 1,
				'unitfrequency' => 86400,
				'priority' => 50,
				'status' => 1,
				'test' => '$conf->pharmacie_stock->enabled'
			],
			1 => [
				'label' => 'Alertes de stock bas',
				'jobtype' => 'method',
				'class' => '/pharmacie_stock/class/pharmaproduct.class.php',
				'objectname' => 'PharmaProduct',
				'method' => 'checkLowStockAlerts',
				'parameters' => '',
				'comment' => 'Vérifier les stocks sous le seuil minimum',
				'frequency' => 2,
				'unitfrequency' => 3600,
				'priority' => 50,
				'status' => 1,
				'test' => '$conf->pharmacie_stock->enabled'
			],
		];

		// Permissions provided by this module
		$this->rights = [];
		$r = 0;
		// Add here entries to declare new permissions
		/*$this->rights[$r][0] = $this->numero + $r;	// Permission id (must not be already used)
		$this->rights[$r][1] = 'Read notes of PharmacieStock';	// Permission label
		$this->rights[$r][3] = 1;					// Permission by default for new user (0/1)
		$this->rights[$r][4] = 'read';				// In php code, permission will be checked by test if ($user->rights->pharmacie_stock->read)
		$this->rights[$r][5] = 'note';				// In php code, permission will be checked by test if ($user->rights->pharmacie_stock->note->read)
		$r++;
		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Create/Update notes of PharmacieStock';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'write';
		$this->rights[$r][5] = 'note';
		$r++;
		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Delete notes of PharmacieStock';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'delete';
		$this->rights[$r][5] = 'note';
		$r++;*/

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Lire les médicaments et lots';
		$this->rights[$r][3] = 1;
		$this->rights[$r][4] = 'read';
		$this->rights[$r][5] = 'all';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Créer/Modifier les médicaments et lots';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'write';
		$this->rights[$r][5] = 'all';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Supprimer les médicaments et lots';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'delete';
		$this->rights[$r][5] = 'all';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Gérer les localisations';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'location';
		$this->rights[$r][5] = 'read';
		$r++;

		$this->rights[$r][0] = $this->numero + $r;
		$this->rights[$r][1] = 'Gérer les lots et péremption';
		$this->rights[$r][3] = 0;
		$this->rights[$r][4] = 'lot';
		$this->rights[$r][5] = 'read';
		$r++;

		// Main menu entries to add
		$this->menu = [];
		$r = 0;
		// Add here entries to declare new menus

		// Top menu
		$this->menu[$r] = [
			'fk_menu' => 0,
			'type' => 'top',
			'titre' => 'Pharmacie',
			'prefix' => img_picto('', $this->picto, 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie',
			'url' => '/pharmacie_stock/index.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 100,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		// Left menu - Médicaments
		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie',
			'type' => 'left',
			'titre' => 'Médicaments',
			'prefix' => img_picto('', 'product', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_medicaments',
			'url' => '/pharmacie_stock/medicament_list.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 101,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie,fk_leftmenu=pharmacie_medicaments',
			'type' => 'left',
			'titre' => 'Nouveau médicament',
			'prefix' => img_picto('', 'add', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_medicament_new',
			'url' => '/pharmacie_stock/medicament_card.php?action=create',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 102,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->write',
			'target' => '',
			'user' => 2,
		];
		$r++;

		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie,fk_leftmenu=pharmacie_medicaments',
			'type' => 'left',
			'titre' => 'Liste des médicaments',
			'prefix' => img_picto('', 'list', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_medicament_list',
			'url' => '/pharmacie_stock/medicament_list.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 103,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		// Left menu - Lots
		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie',
			'type' => 'left',
			'titre' => 'Gestion des Lots',
			'prefix' => img_picto('', 'lot', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_lots',
			'url' => '/pharmacie_stock/lot_list.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 200,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->lot->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		// Left menu - Localisation
		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie',
			'type' => 'left',
			'titre' => 'Localisation',
			'prefix' => img_picto('', 'stock', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_location',
			'url' => '/pharmacie_stock/location_list.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 300,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->location->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		// Left menu - Alertes
		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie',
			'type' => 'left',
			'titre' => 'Alertes',
			'prefix' => img_picto('', 'warning', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_alertes',
			'url' => '/pharmacie_stock/alerte_list.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 400,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->read',
			'target' => '',
			'user' => 2,
		];
		$r++;

		// Left menu - Rapports
		$this->menu[$r] = [
			'fk_menu' => 'fk_mainmenu=pharmacie',
			'type' => 'left',
			'titre' => 'Rapports',
			'prefix' => img_picto('', 'chart', 'class="paddingright pictofixedwidth valignmiddle"'),
			'mainmenu' => 'pharmacie',
			'leftmenu' => 'pharmacie_rapports',
			'url' => '/pharmacie_stock/rapport_stock.php',
			'langs' => 'pharmacie_stock@pharmacie_stock',
			'position' => 500,
			'enabled' => 'isModEnabled("pharmacie_stock")',
			'perms' => '$user->rights->pharmacie_stock->read',
			'target' => '',
			'user' => 2,
		];
		$r++;
		/* BEGIN MODULEBUILDER EXPORT MYOBJECT */
		/*
		$langs->load("pharmacie_stock@pharmacie_stock");
		$this->export_code[$r]=$this->rights_class.'_'.$r;
		$this->export_label[$r]='Médicaments et lots';     // Translation key (used only if key ExportDataset_xxx_z not found)
		$this->export_icon[$r]='pharmacie_stock';
		$keyforclass = 'PharmaMedicament'; $keyforclassfile='/pharmacie_stock/class/medicament.class.php'; $keyforelement='pharmacie_stock@pharmacie_stock';
		include DOL_DOCUMENT_ROOT.'/core/commonfieldsinexport.inc.php';
		$keyforselect='pharmacie_stock'; $keyforaliasextra='extra'; $keyforelement='pharmacie_stock@pharmacie_stock';
		include DOL_DOCUMENT_ROOT.'/core/extrafieldsinexport.inc.php';
		$this->export_sql_start[$r]='SELECT DISTINCT ';
		$this->export_sql_end[$r]  =' FROM '.MAIN_DB_PREFIX.'pharma_medicament as t';
		$this->export_sql_end[$r] .=' WHERE 1 = 1';
		$this->export_sql_end[$r] .=' AND t.entity IN ('.getEntity('pharmacie_stock').')';
		$r++; */
		/* END MODULEBUILDER EXPORT MYOBJECT */
	}

	/**
	 * 	Function called when module is enabled.
	 * 	The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database.
	 * 	It also creates data directories
	 *
	 *     @param      string	$options    Options when enabling module ('', 'noboxes')
	 *     @return     int                 				1 if OK, 0 if KO
	 */
	public function init($options = '')
	{
		global $conf, $langs;

		// Permissions
		$this->remove($options);

		$sql = [];

		// Create tables
		$result = $this->_load_tables('/pharmacie_stock/sql/');

		// Create extrafields
		include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new ExtraFields($this->db);

		// Add extrafields to products for pharmacy-specific fields
		$result1 = $extrafields->addExtraField('pharma_dci', "DCI (Dénomination Commune Internationale)", 'varchar', 1, 255, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result2 = $extrafields->addExtraField('pharma_cip', "Code CIP", 'varchar', 2, 13, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result3 = $extrafields->addExtraField('pharma_classe', "Classe thérapeutique", 'varchar', 3, 255, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result4 = $extrafields->addExtraField('pharma_forme', "Forme pharmaceutique", 'varchar', 4, 100, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result5 = $extrafields->addExtraField('pharma_dosage', "Dosage", 'varchar', 5, 100, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result6 = $extrafields->addExtraField('pharma_liste', "Liste (I/II/III)", 'varchar', 6, 10, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');
		$result7 = $extrafields->addExtraField('pharma_remboursement', "Taux de remboursement", 'varchar', 7, 10, 'product', 0, 0, '', '', 1, '', 1, 0, '', '', 'pharmacie_stock@pharmacie_stock', 'isModEnabled("pharmacie_stock")');

		// Load data
		$dir = DOL_DOCUMENT_ROOT."/custom/pharmacie_stock/sql/";
		if (file_exists($dir.'data.sql')) {
			$result = $this->run_sql($dir.'data.sql', 1);
		}

		return $this->_init($sql, $options);
	}

	/**
	 * 	Function called when module is disabled.
	 *      Remove from database constants, boxes and permissions from Dolibarr database.
	 *
	 *	@param      string	$options    Options when enabling module ('', 'noboxes')
	 *     	@return     int                 				1 if OK, 0 if KO
	 */
	public function remove($options = '')
	{
		$sql = [];

		// Remove extrafields
		include_once DOL_DOCUMENT_ROOT.'/core/class/extrafields.class.php';
		$extrafields = new ExtraFields($this->db);
		$extrafields->delete('pharma_dci', 'product');
		$extrafields->delete('pharma_cip', 'product');
		$extrafields->delete('pharma_classe', 'product');
		$extrafields->delete('pharma_forme', 'product');
		$extrafields->delete('pharma_dosage', 'product');
		$extrafields->delete('pharma_liste', 'product');
		$extrafields->delete('pharma_remboursement', 'product');

		return $this->_remove($sql, $options);
	}
}
