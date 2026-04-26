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
 * \file       htdocs/custom/pharmacie_stock/class/pharmalot.class.php
 * \ingroup    pharmacie_stock
 * \brief      This file is a CRUD class file for PharmaLot (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
if (!class_exists('CommonObject')) {
    require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
}
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for PharmaLot
 */
class PharmaLot extends CommonObject
{
	public $table_element_line;
    public $fk_soc;
    public $socid;
    public $lines;
    public $newref;
    public $oldref;
    public $labelstatus;
    public $labelstatusshort;
    /**
     * @var \User
     */
    public $user_creation;
    /**
     * @var \User
     */
    public $user_validation;
    /**
     * @var \User
     */
    public $user_cloture;
    public $user_creation_id;
    public $user_validation_id;
    public $date_creation;
    public $date_modification;
    public $date_validation;
    /**
	 * @var string ID to identify managed object
	 */
	public $element = 'pharmalot';

	/**
	 * @var string Name of table without prefix where object is stored
	 */
	public $table_element = 'pharma_lot';

	/**
	 * @var int  Does pharmalot support multicompany module ? 0=No test on entity, 1=Test with field entity, 2=Test with link by societe
	 */
	public $ismultientitymanaged = 1;

	/**
	 * @var int  Does pharma lot support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 1;

	/**
	 * @var string String with name of icon for pharmalot. Must be the 'key' value of array $this->picto in module class.
	 */
	public $picto = 'lot@pharmacie_stock';

	const STATUS_VALID = 1;
	const STATUS_EXPIRED = 0;
	const STATUS_CONSUMED = 2;
	const STATUS_DESTROYED = 3;

	/**
	 * 'type' field format:
	 *      'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
	 *      'select' (list of values are in 'options'),
	 *      'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:Sortfield]]]]',
	 *      'chkbxlst:...',
	 *      'varchar(x)',
	 *      'text', 'text:none', 'html',
	 *      'double(24,8)', 'real',
	 *      'date', 'datetime',
	 *      'boolean', 'checkbox', 'radio',
	 *      'price', 'stock',
	 *      'phone', 'mail', 'url',
	 *
	 *      Note: Filter can be a string like "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.nature:is:NULL)"
	 * 'label' the translation key.
	 * 'picto' is code of a picto to show before value in forms
	 * 'enabled' is a condition when the field must be managed (Example: 1 or '$conf->global->MY_SETUP_PARAM' or '!empty($conf->multicurrency->enabled)' ...)
	 * 'position' is the sort order of field.
	 * 'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 * 'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form only (not create). 5=Visible on list and view only (not create/not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 * 'noteditable' says if field is not editable in setFormEditEntity or standard edition (1 or 0).
	 * 'default' is a default value for creation (can still be overwrote by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVooxx)' where oo is the current month and xx is an incremental sequence of order creation in current month.
	 * 'index' if we want an index in database.
	 * 'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommended to name the field fk_...).
	 * 'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 * 'isameasure' must be set to 1 if you want to have a total on list for this field. Field type must be summable like integer or double(24,8).
	 * 'css' and 'cssview' and 'csslist' are CSS style to use on input, on view, or on list
	 * 'help' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
	 * 'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 * 'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the constructor, but is set externally by ->insertExtraFields() when adding or updating extrafields.
	 * 'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0" => "Draft", "1" => "Active", "-1" => "Cancel"). Note that for a list of values that come from an external table, you can use 'type' => 'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter]]]'.
	 * 'comment' is not used. You can store here any text of your choice.
	 */

	// BEGIN MODULEBUILDER PROPERTIES
	/**
	 * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields=[
		'rowid' => ['type'=>'integer', 'label'=>'TechnicalID', 'enabled'=>'1', 'position'=>1, 'notnull'=>1, 'visible'=>0, 'noteditable'=>'1', 'index'=>1, 'comment'=>"Id"],
		'ref' => ['type'=>'varchar(128)', 'label'=>'Ref', 'enabled'=>'1', 'position'=>10, 'notnull'=>1, 'visible'=>4, 'noteditable'=>'1', 'default'=>'(PROV)', 'index'=>1, 'searchall'=>1, 'showoncombobox'=>'1', 'validate'=>'1', 'comment'=>"Reference of object"],
		'fk_product' => ['type'=>'integer:Product:product/class/product.class.php:1', 'label'=>'Produit', 'enabled'=>'1', 'position'=>20, 'notnull'=>1, 'visible'=>1, 'index'=>1, 'foreignkey'=>'product.rowid', 'searchall'=>1, 'help'=>"Produit associé au lot", 'validate'=>'1',],
		'num_lot' => ['type'=>'varchar(128)', 'label'=>'Numéro de lot', 'enabled'=>'1', 'position'=>30, 'notnull'=>1, 'visible'=>1, 'searchall'=>1, 'help'=>"Numéro de lot du fabricant", 'validate'=>'1',],
		'date_fabrication' => ['type'=>'date', 'label'=>'Date de fabrication', 'enabled'=>'1', 'position'=>40, 'notnull'=>0, 'visible'=>1, 'validate'=>'1',],
		'date_peremption' => ['type'=>'date', 'label'=>'Date de péremption', 'enabled'=>'1', 'position'=>50, 'notnull'=>1, 'visible'=>1, 'validate'=>'1',],
		'quantity' => ['type'=>'real', 'label'=>'Quantité', 'enabled'=>'1', 'position'=>60, 'notnull'=>1, 'visible'=>1, 'default'=>'0', 'isameasure'=>'1', 'help'=>"Quantité restante dans le lot", 'validate'=>'1',],
		'fk_warehouse' => ['type'=>'integer:Entrepot:product/stock/class/entrepot.class.php:1', 'label'=>'Entrepôt', 'enabled'=>'1', 'position'=>70, 'notnull'=>0, 'visible'=>1, 'index'=>1, 'foreignkey'=>'entrepot.rowid', 'searchall'=>1, 'help'=>"Entrepôt de stockage", 'validate'=>'1',],
		'fk_location' => ['type'=>'integer:PharmaLocation:pharmacie_stock/class/pharmalocation.class.php:1', 'label'=>'Emplacement', 'enabled'=>'1', 'position'=>80, 'notnull'=>0, 'visible'=>1, 'index'=>1, 'foreignkey'=>'pharma_location.rowid', 'searchall'=>1, 'help'=>"Emplacement précis dans l'entrepôt", 'validate'=>'1',],
		'status' => ['type'=>'integer', 'label'=>'Statut', 'enabled'=>'1', 'position'=>90, 'notnull'=>1, 'visible'=>2, 'index'=>1, 'arrayofkeyval'=>['1'=>'Valide', '0'=>'Périmé', '2'=>'Épuisé', '3'=>'Détruit'], 'validate'=>'1',],
		'commentaire' => ['type'=>'html', 'label'=>'Commentaire', 'enabled'=>'1', 'position'=>100, 'notnull'=>0, 'visible'=>3, 'validate'=>'1',],
		'fk_user_creat' => ['type'=>'integer:User:user/class/user.class.php', 'label'=>'UserAuthor', 'enabled'=>'1', 'position'=>510, 'notnull'=>1, 'visible'=>-2, 'foreignkey'=>'user.rowid',],
		'fk_user_modif' => ['type'=>'integer:User:user/class/user.class.php', 'label'=>'UserModif', 'enabled'=>'1', 'position'=>511, 'notnull'=>-1, 'visible'=>-2,],
		'datec' => ['type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>'1', 'position'=>500, 'notnull'=>1, 'visible'=>-2,],
		'tms' => ['type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>'1', 'position'=>501, 'notnull'=>0, 'visible'=>-2,],
		'import_key' => ['type'=>'varchar(14)', 'label'=>'ImportId', 'enabled'=>'1', 'position'=>1000, 'notnull'=>-1, 'visible'=>-2,],
	];
	public $rowid;
	public $ref;
	public $fk_product;
	public $num_lot;
	public $date_fabrication;
	public $date_peremption;
	public $quantity;
	public $fk_warehouse;
	public $fk_location;
	public $status;
	public $commentaire;
	public $fk_user_creat;
	public $fk_user_modif;
	public $datec;
	public $tms;
	public $import_key;
	// END MODULEBUILDER PROPERTIES

	
	// If this object has a sub table with lines

	// /**
	//  * @var string    Name of subtable line
	//  */
	// public $table_element_line = 'pharmacie_stock_pharmalotline';

	// /**
	//  * @var string    Field with ID of parent key if this field has a parent
	//  */
	// public $fk_element = 'fk_pharmalot';

	// /**
	//  * @var string    Name of subtable class that manage subtable lines
	//  */
	// public $class_element_line = 'PharmaLotline';

	// /**
	//  * @var array	List of child tables. To test if we can delete object.
	//  */
	// protected $childtables = array();

	// /**
	//  * @var array    List of child tables. To know object to delete on cascade.
	//  */
	// protected $childtablesoncascade = array('pharmacie_stock_pharmalotdet');

	// /**
	//  * @var PharmaLotLine[]     Array of subtable lines
	//  */
	// public $lines = array();


	/**
	 * Constructor
	 *
	 * @param DoliDb $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $conf, $langs;

		$this->db = $db;

		if (empty($conf->global->MAIN_SHOW_TECHNICAL_ID)) {
            $this->fields['rowid']['visible']=0;
        }
		if (empty($conf->multicompany->enabled)) {
            $this->fields['entity']['enabled']=0;
        }
	}

	/**
	 * Create object into database
	 *
	 * @param  User $user      User that creates
	 * @param  bool $notrigger false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = false)
	{
		//$resultvalidate = $this->validate($user, $notrigger);

		return $this->createCommon($user, $notrigger);
	}

	/**
	 * Clone an object into another one
	 *
	 * @param   User    $user       User that creates
	 * @param   int     $fromid     Id of object to clone
	 * @return  mixed               New object created, <0 if KO
	 */
	public function createFromClone(User $user, $fromid): \PharmaLot|int
	{
		global $langs, $extrafields;
		$error = 0;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$object = new self($this->db);

		$this->db->begin();

		// Load source object
		$result = $object->fetchCommon($fromid);
		if ($result > 0 && ! empty($object->table_element_line)) {
			$object->fetchLines();
		}

		// get lines so they will be clone
		//foreach($this->lines as $line)
		//	$line->fetch_optionals();

		// Reset some properties
		unset($object->id);
		unset($object->fk_user_creat);
		unset($object->import_key);

		// Clear fields
		$object->ref = empty($this->fields['ref']['default']) ? "Copy_Of_".$object->ref : $this->fields['ref']['default'];
		$object->label = empty($this->fields['label']['default']) ? $langs->trans("CopyOf")." " : $this->fields['label']['default'];
		// ...
		// Clear extrafields that are unique
		if (is_array($object->array_options) && count($object->array_options) > 0) {
			$extrafields->fetch_name_optionals_label($object->table_element);
			foreach (array_keys($object->array_options) as $key) {
				$shortkey = preg_replace('/options_/', '', $key);
				if (! empty($extrafields->attributes[$object->element][$shortkey]['unique'])) {
					//var_dump($key); var_dump($clonedObj->array_options[$key]); exit;
					unset($object->array_options[$key]);
				}
			}
		}

		// Create clone
		$object->context['createfromclone'] = 'createfromclone';
		$result = $object->createCommon($user);
		if ($result < 0) {
			$error++;
			$this->error = $object->error;
			$this->errors = $object->errors;
		}

		// copy internal contacts
        if ($error === 0 && $this->copy_linked_contact($object, 'internal') < 0) {
			$error++;
		}

		// copy external contacts if same company
        if ($error === 0 && (property_exists($this, 'fk_soc') && $this->fk_soc == $object->socid)) {
			if ($this->copy_linked_contact($object, 'external') < 0) {
					$error++;
				}
		}

		unset($object->context['createfromclone']);

		// End
		if ($error === 0) {
			$this->db->commit();
			return $object;
		}
        $this->db->rollback();
        return -1;
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param int    $id   Id object
	 * @param string $ref  Ref
	 * @return int         <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null)
	{
		//if ($result > 0 && ! empty($this->table_element_line)) $this->fetchLines();
		return $this->fetchCommon($id, $ref);
	}

	/**
	 * Load object lines in memory from the database
	 *
	 * @return int         <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetchLines(): int
	{
		$this->lines=[];

		// Load lines with object PharmaLotLine

		return count($this->lines)?1:0;
	}

	/**
	 * Load list of objects in memory from the database.
	 *
	 * @param  string      $sortorder    Sort Order
	 * @param  string      $sortfield    Sort field
	 * @param  int         $limit        limit
	 * @param  int         $offset       Offset
	 * @param  array       $filter       Filter array. Example array('field'=>'valueforlike', 'fieldurl'=>'valueforlike', ...)
	 * @param  string      $filtermode   Filter mode (AND or OR)
	 * @return array|int                 int <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = [], string $filtermode = 'AND'): array|int
	{
		global $conf;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$records = [];

		$sql = 'SELECT ';
		$sql .= $this->getFieldList('t');
		$sql .= ' FROM '.MAIN_DB_PREFIX.$this->table_element.' as t';
		if ($this->ismultientitymanaged !== null && $this->ismultientitymanaged == 1) {
            $sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
        } else {
            $sql .= ' WHERE 1 = 1';
        }
		// Manage filter
		$sqlwhere = [];
		foreach ($filter as $key => $value) {
				if ($key == 't.rowid') {
					$sqlwhere[] = $key.'='.$value;
				}
				elseif (in_array($this->fields[$key]['type'], ['date', 'datetime', 'timestamp'])) {
					$sqlwhere[] = $key.' = \''.$this->db->idate($value).'\'';
				}
				elseif (in_array($key, ['fk_product', 'fk_warehouse', 'fk_location'])) {
					$sqlwhere[] = $key.' = '.((int) $value);
				}
				elseif ($key == 'status') {
					$sqlwhere[] = $key.' = '.((int) $value);
				}
				elseif ($key == 'date_peremption') {
					$sqlwhere[] = $key.' <= \''.$this->db->idate($value).'\'';
				}
				elseif (is_array($value) && isset($value['operator']) && isset($value['value'])) {
					$sqlwhere[] = $key.' '.$value['operator'].' '.((float) $value['value']);
				}
				else {
					$sqlwhere[] = $key.' LIKE \'%'.$this->db->escape($value).'%\'';
				}
			}
		if (count($sqlwhere) > 0) {
			$sql .= ' AND ('.implode(' '.$filtermode.' ', $sqlwhere).')';
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= ' '.$this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num))
			{
				$obj = $this->db->fetch_object($resql);

				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);

				$records[$record->id] = $record;

				$i++;
			}
			$this->db->free($resql);

			return $records;
		}
        $this->errors[] = 'Error '.$this->db->lasterror();
        dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
        return -1;
	}

	/**
	 * Update object into database
	 *
	 * @param  User $user      User that modifies
	 * @param  bool $notrigger false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = false)
	{
		return $this->updateCommon($user, $notrigger);
	}

	/**
	 * Delete object in database
	 *
	 * @param User $user       User that deletes
	 * @param bool $notrigger  false=launch triggers after, true=disable triggers
	 * @return int             <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = false)
	{
		return $this->deleteCommon($user, $notrigger);
		//return $this->deleteCommon($user, $notrigger, 1);
	}

	/**
	 * 	Validate object
	 *
	 * 	@param		User	$user			User that validate
	 *  	@param     	int			$notrigger		1=Does not execute triggers, 0= execute triggers
	 * 	@return   	int						<0 if KO, 0=Nothing done, >0 if OK
	 */
	public function validate(\User $user, $notrigger = 0): int
	{
		global $conf, $langs;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

		$error = 0;

		// Protection
		if ($this->status == self::STATUS_VALID) {
			dol_syslog(static::class."::validate object already validated", LOG_WARNING);
			return 0;
		}

		/* if (! ((empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->write))
		 && ! (!empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->pharmalot_advance->validate))))
		 {
		 $this->error='NotEnoughPermissions';
		 dol_syslog(get_class($this)."::validate ".$this->error, LOG_ERR);
		 return -1;
		 }*/

		$now = dol_now();

		$this->db->begin();

		// Define new ref
		if (preg_match('/^\(PROV/i', $this->ref) || empty($this->ref)) { // empty should not happened, but when it occurs, the test save life
			$num = $this->getNextNumRef();
		} else {
			$num = $this->ref;
		}
		$this->newref = dol_sanitizeFileName($num);

		// Validate
		$sql = "UPDATE ".MAIN_DB_PREFIX.$this->table_element;
		$sql .= " SET ref = '".$this->db->escape($num)."',";
		$sql .= " status = ".self::STATUS_VALID;
		$sql .= " WHERE rowid = ".((int) $this->id);

		dol_syslog(static::class."::validate()", LOG_DEBUG);
		$resql = $this->db->query($sql);
		if (!$resql) {
			dol_print_error($this->db);
			$this->error = $this->db->lasterror();
			$error++;
		}

		if (!$error && !$notrigger) {
			// Call trigger
			$result = $this->call_trigger('PHARMALOT_VALIDATE', $user);
			if ($result < 0) {
                $error++;
            }
			// End call triggers
		}

		if ($error === 0) {
			$this->oldref = $this->ref;

			// Rename directory if dir was a temporary ref
			if (preg_match('/^\(PROV/i', $this->ref)) {
				// Now we rename also files into index
				$sql = 'UPDATE '.MAIN_DB_PREFIX."ecm_files set filename = CONCAT('".$this->db->escape($this->newref)."', SUBSTR(filename, ".(strlen($this->ref) + 1).")), filepath = 'pharmalot/".$this->db->escape($this->newref)."'";
				$sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath = 'pharmalot/".$this->db->escape($this->ref)."' and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) { $error++; $this->error = $this->db->lasterror(); }

				// We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
				$oldref = dol_sanitizeFileName($this->ref);
				$newref = dol_sanitizeFileName($num);
				$dir_output = $conf->pharmacie_stock->dir_output;
				if (empty($dir_output)) {
                    $dir_output = DOL_DATA_ROOT.'/pharmacie_stock';
                }
				$olddir = $dir_output.'/pharmalot/'.$oldref;
				$newdir = $dir_output.'/pharmalot/'.$newref;
				if (file_exists($olddir)) {
					$res = @rename($olddir, $newdir);
					if (!$res) {
						$langs->load("errors");
						$this->error = $langs->trans('ErrorFailToRenameDir', $olddir, $newdir);
						$error++;
					}
				}
			}
		}

		// Set new ref and current status
		if ($error === 0) {
			$this->ref = $num;
			$this->status = self::STATUS_VALID;
            $this->db->commit();
            return 1;
		}
        $this->db->rollback();
        return -1;
	}


	/**
	 *	Set draft status
	 *
	 * 	@param		User	$user			Object user that modify
	 *  	@param     	int			$notrigger		1=Does not execute triggers, 0=Execute triggers
	 * 	@return   	int						0 if OK, <0 if KO
	 */
	public function setDraft(\User $user, $notrigger = 0)
	{
		// Protection
		if ($this->status <= self::STATUS_VALID) {
			return 0;
		}

		/* if (! ((empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->write))
		 && ! (!empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->pharmalot_advance->validate))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_VALID, $notrigger, 'PHARMALOT_UNVALIDATE');
	}

	/**
	 *	Set expired status
	 *
	 * 	@param		User	$user			Object user that modify
	 *  	@param     	int			$notrigger		1=Does not execute triggers, 0=Execute triggers
	 * 	@return   	int						0 if OK, <0 if KO
	 */
	public function setExpired(\User $user, $notrigger = 0)
	{
		// Protection
		if ($this->status == self::STATUS_EXPIRED) {
			return 0;
		}

		/* if (! ((empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->write))
		 && ! (!empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->pharmalot_advance->validate))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_EXPIRED, $notrigger, 'PHARMALOT_EXPIRE');
	}

	/**
	 * 	Set destroyed status
	 *
	 * 	@param		User	$user			Object user that modify
	 *  	@param     	int			$notrigger		1=Does not execute triggers, 0=Execute triggers
	 * 	@return   	int						0 if OK, <0 if KO
	 */
	public function setDestroyed(\User $user, $notrigger = 0)
	{
		// Protection
		if ($this->status == self::STATUS_DESTROYED) {
			return 0;
		}

		/* if (! ((empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->write))
		 && ! (!empty($conf->global->MAIN_USE_ADVANCED_PERMS) && !empty($user->rights->pharmacie_stock->pharmalot->pharmalot_advance->validate))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_DESTROYED, $notrigger, 'PHARMALOT_DESTROY');
	}

	/**
     *	getTooltipContentArray
     *	 *  	@param  		int		$params			type of params
     */
    public function getTooltipContentArray($params): array
	{
		global $conf, $langs, $user;

		$langs->load('pharmacie_stock@pharmacie_stock');

		$datas = [];

		if ($user->rights->pharmacie_stock->lot->read) {
			$datas['picto'] = img_picto('', $this->picto).' <u class="paddingrightonly">'.$langs->trans("PharmaLot").'</u>';
			if ($this->status !== null) {
				$datas['status'] = ' '.$this->getLibStatut(5);
			}
			$datas['ref'] = '<br><b>'.$langs->trans('Ref').':</b> '.$this->ref;
			$datas['num_lot'] = '<br><b>'.$langs->trans('NumLot').':</b> '.$this->num_lot;
			$datas['date_peremption'] = '<br><b>'.$langs->trans('DatePeremption').':</b> '.dol_print_date($this->date_peremption, 'day');
			$datas['quantity'] = '<br><b>'.$langs->trans('Quantity').':</b> '.$this->quantity;
		}

		return $datas;
	}

	/**
	 * 	Return a link to the object card (with optionaly the picto)
	 *
	 *	@param		int		$withpicto				Add picto into link
	 *	@param		string	$option						Where point the link (optional)
	 *	@param		int		$maxlength					Maxlength of ref (optional)
	 *	@param		int		$notooltip					1=Disable tooltip
	 *	@param  		int     $save_lastsearch_value	-1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
	 *	@return		string								String with URL
	 */
	public function getNomUrl($withpicto = 0, $option = '', $maxlength = 0, $notooltip = 0, $save_lastsearch_value = -1): string
	{
		global $conf, $langs, $user;

		if (!empty($conf->dol_no_mouse_hover)) {
            $notooltip = 1;
        } // Force disable tooltips

		$result = '';

		$label = img_picto('', $this->picto).' <u class="paddingrightonly">'.$langs->trans("PharmaLot").'</u>';
		if ($this->status !== null) {
			$label .= ' '.$this->getLibStatut(5);
		}
		$label .= '<br>';
		$label .= '<b>'.$langs->trans('Ref').':</b> '.$this->ref;
		$label .= '<br><b>'.$langs->trans('NumLot').':</b> '.$this->num_lot;
		$label .= '<br><b>'.$langs->trans('DatePeremption').':</b> '.dol_print_date($this->date_peremption, 'day');

		$url = dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?id='.$this->id;

		if ($option != 'nolink') {
			// Add param to save lastsearch_values or not
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
                $add_save_lastsearch_values = 1;
            }
			if ($add_save_lastsearch_values !== 0) {
				$url .= '&save_lastsearch_values=1';
			}
		}

		$linkclose = '';
		if (empty($notooltip)) {
			if (!empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
				$label = $langs->trans("ShowPharmaLot");
				$linkclose .= ' alt="'.dol_escape_htmltag($label, 1).'"';
			}
			$linkclose .= ' title="'.dol_escape_htmltag($label, 1).'"';
			$linkclose .= ' class="classfortooltip"';
		}

		$linkstart = '<a href="'.$url.'"';
		$linkstart .= $linkclose.'>';
		$linkend = '</a>';

		$result .= $linkstart;
        if ($withpicto) {
            $result .= img_object(($notooltip ? '' : $label), ($this->picto ?: 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'classfortooltip"'), 0, 0, $notooltip ? 0 : 1);
        }
        if ($withpicto != 2) {
            $result .= $this->ref;
        }
		//if ($withpicto != 2) $result.=(($addlabel && $this->label) ? $sep . dol_trunc($this->label, ($addlabel > 1 ? $addlabel : 0)) : '');

		return $result . $linkend;
	}

	/**
	 * 	Return the label of the status
	 *
	 * 	@param          int		$mode       0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 * 	@return         string              Label of status
	 */
	public function getLibStatut($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *	Return the status
	 *
	 *	@param		int		$status         Id status
	 *	@param      int		$mode           0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *	@return     string					Label of status
	 */
	public function LibStatut($status, $mode = 0)
	{
		// phpcs:enable
		if (empty($this->labelstatus)) {
			global $langs;
			//$langs->load("pharmacie_stock@pharmacie_stock");
			$this->labelstatus[self::STATUS_VALID] = $langs->transnoentitiesnoconv('Valid');
			$this->labelstatus[self::STATUS_EXPIRED] = $langs->transnoentitiesnoconv('Expired');
			$this->labelstatus[self::STATUS_CONSUMED] = $langs->transnoentitiesnoconv('Consumed');
			$this->labelstatus[self::STATUS_DESTROYED] = $langs->transnoentitiesnoconv('Destroyed');
			$this->labelstatusshort[self::STATUS_VALID] = $langs->transnoentitiesnoconv('Valid');
			$this->labelstatusshort[self::STATUS_EXPIRED] = $langs->transnoentitiesnoconv('Expired');
			$this->labelstatusshort[self::STATUS_CONSUMED] = $langs->transnoentitiesnoconv('Consumed');
			$this->labelstatusshort[self::STATUS_DESTROYED] = $langs->transnoentitiesnoconv('Destroyed');
		}

		$statusType = 'status'.$status;
		if ($status == self::STATUS_VALID) {
            $statusType = 'status4';
        }
		if ($status == self::STATUS_EXPIRED) {
            $statusType = 'status8';
        }
		if ($status == self::STATUS_CONSUMED) {
            $statusType = 'status6';
        }
		if ($status == self::STATUS_DESTROYED) {
            $statusType = 'status9';
        }

		return dolGetStatus($this->labelstatus[$status], $this->labelstatusshort[$status], '', $statusType, $mode);
	}

	/**
     * 	Load the info information in the object
     *
     * 	@param  int		$id       Id of object
     */
    public function info($id): void
	{
		$sql = 'SELECT rowid, date_creation as datec, tms as datem,';
		$sql .= ' fk_user_creat, fk_user_modif';
		$sql .= ' FROM '.MAIN_DB_PREFIX.$this->table_element.' as t';
		$sql .= ' WHERE t.rowid = '.((int) $id);

		$result = $this->db->query($sql);
		if ($result) {
			if ($this->db->num_rows($result)) {
				$obj = $this->db->fetch_object($result);
				$this->id = $obj->rowid;
				if (!empty($obj->fk_user_author)) {
					$cuser = new User($this->db);
					$cuser->fetch($obj->fk_user_author);
					$this->user_creation = $cuser;
				}
				if (!empty($obj->fk_user_valid)) {
					$vuser = new User($this->db);
					$vuser->fetch($obj->fk_user_valid);
					$this->user_validation = $vuser;
				}
				if (!empty($obj->fk_user_cloture)) {
					$cluser = new User($this->db);
					$cluser->fetch($obj->fk_user_cloture);
					$this->user_cloture = $cluser;
				}
				$this->user_creation_id = $obj->fk_user_author;
				$this->user_validation_id = $obj->fk_user_valid;
				$this->date_creation     = $this->db->jdate($obj->datec);
				$this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
				$this->date_validation   = empty($obj->datev) ? '' : $this->db->jdate($obj->datev);
			}
			$this->db->free($result);
		} else {
			dol_print_error($this->db);
		}
	}

	/**
     * Initialise object with example values
     * Id must be 0 if object instance is a specimen
     */
    public function initAsSpecimen(): void
	{
		// Set here init that are not commonf fields
		// $this->property1 = ...;
		// $this->property2 = ...;
	}

	/**
	 * 	Creates an array of lines
	 *
	 * 	@param string		$sortorder			Sort order
	 * 	@param string		$sortfield			Sort field
	 * 	@param int			$limit				limit
	 * 	@param int			$offset				Offset
	 * 	@param array			$filter				Filter array. Example array('field'=>'valueforlike', 'fieldurl'=>'valueforlike', ...)
	 * 	@return array|							Array of lines
	 */
	public function fetchLinesCommon($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = [], $filtermode = 'AND')
	{
		$records = [];
		$sql = 'SELECT ';
		$sql .= $this->getFieldList('t');
		$sql .= ' FROM '.MAIN_DB_PREFIX.$this->table_element_line.' as t';
		$sql .= ' WHERE t.fk_pharmalot = '.((int) $this->id);
		// Manage filter
		$sqlwhere = [];
		if (count($filter) > 0) {
			foreach ($filter as $key => $value) {
				if ($key == 't.rowid') {
					$sqlwhere[] = $key.'='.$value;
				}
				elseif (in_array($this->fields[$key]['type'], array('date', 'datetime', 'timestamp'))) {
					$sqlwhere[] = $key.' = \''.$this->db->idate($value).'\'';
				}
				else {
					$sqlwhere[] = $key.' LIKE \'%'.$this->db->escape($value).'%\'';
				}
			}
		}
		if (count($sqlwhere) > 0) {
			$sql .= ' AND ('.implode(' '.$filtermode.' ', $sqlwhere).')';
		}
		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= ' '.$this->db->plimit($limit, $offset);
		}
		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num))
			{
				$obj = $this->db->fetch_object($resql);
				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);
				$records[$record->id] = $record;
				$i++;
			}
			$this->db->free($resql);

			return $records;
		}
        $this->errors[] = 'Error '.$this->db->lasterror();
        dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
        return -1;
	}

	/**
	 * Check expiration alerts and create alerts
	 *
	 * @return int Number of alerts created
	 */
	public function checkExpirationAlerts(): int
	{
		global $conf, $langs;

		$alertDays = empty($conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS) ? 30 : $conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS;
		$now = dol_now();
		$alertDate = dol_time_plus_duree($now, $alertDays, 'd');

		$sql = "SELECT rowid, fk_product, num_lot, date_peremption, quantity 
				FROM ".MAIN_DB_PREFIX."pharma_lot 
				WHERE status = ".self::STATUS_VALID."
				AND date_peremption <= '".$this->db->idate($alertDate)."'
				AND date_peremption >= '".$this->db->idate($now)."'
				AND rowid NOT IN (
					SELECT fk_lot FROM ".MAIN_DB_PREFIX."pharma_alerte 
					WHERE fk_type = 1 AND etat < 2 AND fk_lot IS NOT NULL
				)";

		$resql = $this->db->query($sql);
		$nbAlerts = 0;

		if ($resql) {
			while ($obj = $this->db->fetch_object($resql)) {
				// Create alert
				$alertSql = "INSERT INTO ".MAIN_DB_PREFIX."pharma_alerte 
					(entity, fk_type, fk_product, fk_lot, label, description, date_alerte, etat, datec)
					VALUES (1, 1, ".$obj->fk_product.", ".$obj->rowid.", 
					'Alerte de péremption', 
					'Le lot ".$this->db->escape($obj->num_lot)." arrive à expiration le ".dol_print_date($this->db->jdate($obj->date_peremption), 'day').". Quantité restante: ".$obj->quantity."', 
					'".$this->db->idate($obj->date_peremption)."', 0, '".$this->db->idate($now)."')";

				if ($this->db->query($alertSql)) {
					$nbAlerts++;
				}
			}
			$this->db->free($resql);
		}

		return $nbAlerts;
	}
}
