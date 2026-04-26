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
 * \file       htdocs/custom/pharmacie_stock/class/pharmalocation.class.php
 * \ingroup    pharmacie_stock
 * \brief      This file is a CRUD class file for PharmaLocation (Create/Read/Update/Delete)
 */

if (!class_exists('CommonObject')) {
    require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
}

/**
 * Class for PharmaLocation
 */
class PharmaLocation extends CommonObject
{
    public $table_element_line;
    public $lines;
    public $labelstatus;
    public $labelstatusshort;
    
    public $element = 'pharmalocation';
    public $table_element = 'pharma_location';
    public $ismultientitymanaged = 1;
    public $isextrafieldmanaged = 1;
    public $picto = 'stock@pharmacie_stock';

    const TYPE_WAREHOUSE = 'warehouse';
    const TYPE_RACK = 'rack';
    const TYPE_SHELF = 'shelf';
    const TYPE_DRAWER = 'drawer';

    public $fields = [
        'rowid' => ['type'=>'integer', 'label'=>'TechnicalID', 'enabled'=>'1', 'position'=>1, 'notnull'=>1, 'visible'=>0, 'noteditable'=>'1', 'index'=>1, 'comment'=>"Id"],
        'ref' => ['type'=>'varchar(128)', 'label'=>'Ref', 'enabled'=>'1', 'position'=>10, 'notnull'=>1, 'visible'=>1, 'index'=>1, 'searchall'=>1, 'validate'=>'1', 'comment'=>"Reference"],
        'label' => ['type'=>'varchar(255)', 'label'=>'Label', 'enabled'=>'1', 'position'=>20, 'notnull'=>1, 'visible'=>1, 'searchall'=>1, 'validate'=>'1'],
        'type' => ['type'=>'varchar(50)', 'label'=>'Type', 'enabled'=>'1', 'position'=>30, 'notnull'=>1, 'visible'=>1, 'arrayofkeyval'=>['warehouse'=>'Entrepôt', 'rack'=>'Rayon', 'shelf'=>'Étagère', 'drawer'=>'Tiroir'], 'validate'=>'1'],
        'fk_parent' => ['type'=>'integer:PharmaLocation:pharmacie_stock/class/pharmalocation.class.php:1', 'label'=>'Parent', 'enabled'=>'1', 'position'=>40, 'notnull'=>0, 'visible'=>1, 'foreignkey'=>'pharma_location.rowid', 'help'=>"Emplacement parent"],
        'description' => ['type'=>'html', 'label'=>'Description', 'enabled'=>'1', 'position'=>50, 'notnull'=>0, 'visible'=>3],
        'status' => ['type'=>'integer', 'label'=>'Statut', 'enabled'=>'1', 'position'=>100, 'notnull'=>1, 'visible'=>2, 'default'=>'1', 'arrayofkeyval'=>['1'=>'Actif', '0'=>'Inactif']],
        'fk_user_creat' => ['type'=>'integer:User:user/class/user.class.php', 'label'=>'UserAuthor', 'enabled'=>'1', 'position'=>510, 'notnull'=>1, 'visible'=>-2],
        'fk_user_modif' => ['type'=>'integer:User:user/class/user.class.php', 'label'=>'UserModif', 'enabled'=>'1', 'position'=>511, 'notnull'=>-1, 'visible'=>-2],
        'datec' => ['type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>'1', 'position'=>500, 'notnull'=>1, 'visible'=>-2],
        'tms' => ['type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>'1', 'position'=>501, 'notnull'=>0, 'visible'=>-2],
        'import_key' => ['type'=>'varchar(14)', 'label'=>'ImportId', 'enabled'=>'1', 'position'=>1000, 'notnull'=>-1, 'visible'=>-2],
    ];

    public $rowid;
    public $ref;
    public $label;
    public $type;
    public $fk_parent;
    public $description;
    public $status;
    public $fk_user_creat;
    public $fk_user_modif;
    public $datec;
    public $tms;
    public $import_key;

    public function __construct(DoliDB $db)
    {
        global $conf, $langs;
        $this->db = $db;
        if (empty($conf->global->MAIN_SHOW_TECHNICAL_ID)) {
            $this->fields['rowid']['visible'] = 0;
        }
    }

    public function create(User $user, $notrigger = false)
    {
        return $this->createCommon($user, $notrigger);
    }

    public function fetch($id, $ref = null)
    {
        return $this->fetchCommon($id, $ref);
    }

    public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = [], $filtermode = 'AND')
    {
        global $conf;
        $records = [];
        $sql = 'SELECT '.$this->getFieldList('t').' FROM '.MAIN_DB_PREFIX.$this->table_element.' as t';
        if ($this->ismultientitymanaged == 1) {
            $sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
        } else {
            $sql .= ' WHERE 1 = 1';
        }
        $sqlwhere = [];
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 't.rowid') {
                    $sqlwhere[] = $key.'='.$value;
                } elseif ($key == 'type') {
                    $sqlwhere[] = $key.' = \''.$this->db->escape($value).'\'';
                } elseif ($key == 'fk_parent') {
                    $sqlwhere[] = $key.' = '.((int) $value);
                } else {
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
            while ($i < ($limit ? min($limit, $num) : $num)) {
                $obj = $this->db->fetch_object($resql);
                $record = new self($this->db);
                $record->setVarsFromFetchObj($obj);
                $records[$record->id] = $record;
                $i++;
            }
            $this->db->free($resql);
            return $records;
        } else {
            $this->errors[] = 'Error '.$this->db->lasterror();
            dol_syslog(__METHOD__.' '.join(',', $this->errors), LOG_ERR);
            return -1;
        }
    }

    public function update(User $user, $notrigger = false)
    {
        return $this->updateCommon($user, $notrigger);
    }

    public function delete(User $user, $notrigger = false)
    {
        return $this->deleteCommon($user, $notrigger);
    }

    public function getNomUrl($withpicto = 0, $option = '', $maxlength = 0, $notooltip = 0, $save_lastsearch_value = -1)
    {
        global $conf, $langs, $user;
        if (!empty($conf->dol_no_mouse_hover)) $notooltip = 1;
        $result = '';
        $label = img_picto('', $this->picto).' <u class="paddingrightonly">'.$langs->trans("PharmaLocation").'</u>';
        $label .= '<br><b>'.$langs->trans('Ref').':</b> '.$this->ref;
        $label .= '<br><b>'.$langs->trans('Label').':</b> '.$this->label;
        $url = dol_buildpath('/pharmacie_stock/location_card.php', 1).'?id='.$this->id;
        if ($option != 'nolink') {
            $add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
            if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) $add_save_lastsearch_values = 1;
            if ($add_save_lastsearch_values) {
                $url .= '&save_lastsearch_values=1';
            }
        }
        $linkclose = '';
        if (empty($notooltip)) {
            if (!empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
                $label = $langs->trans("ShowPharmaLocation");
                $linkclose .= ' alt="'.dol_escape_htmltag($label, 1).'"';
            }
            $linkclose .= ' title="'.dol_escape_htmltag($label, 1).'"';
            $linkclose .= ' class="classfortooltip"';
        }
        $linkstart = '<a href="'.$url.'"'.$linkclose.'>';
        $linkend = '</a>';
        $result .= $linkstart;
        if ($withpicto) $result .= img_object(($notooltip ? '' : $label), ($this->picto ?: 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'classfortooltip"'), 0, 0, $notooltip ? 0 : 1);
        if ($withpicto != 2) $result .= $this->ref.' - '.$this->label;
        $result .= $linkend;
        return $result;
    }

    public function getLibStatut($mode = 0)
    {
        return $this->LibStatut($this->status, $mode);
    }

    public function LibStatut($status, $mode = 0)
    {
        if (empty($this->labelstatus)) {
            global $langs;
            $this->labelstatus[1] = $langs->transnoentitiesnoconv('Active');
            $this->labelstatus[0] = $langs->transnoentitiesnoconv('Inactive');
            $this->labelstatusshort[1] = $langs->transnoentitiesnoconv('Active');
            $this->labelstatusshort[0] = $langs->transnoentitiesnoconv('Inactive');
        }
        $statusType = 'status'.$status;
        if ($status == 1) $statusType = 'status4';
        if ($status == 0) $statusType = 'status6';
        return dolGetStatus($this->labelstatus[$status], $this->labelstatusshort[$status], '', $statusType, $mode);
    }

    public function getHierarchy()
    {
        $hierarchy = [];
        $sql = "SELECT t.rowid, t.ref, t.label, t.type, t.fk_parent 
                FROM ".MAIN_DB_PREFIX.$this->table_element." as t
                WHERE t.status = 1
                ORDER BY t.type, t.ref";
        $resql = $this->db->query($sql);
        if ($resql) {
            while ($obj = $this->db->fetch_object($resql)) {
                $hierarchy[$obj->rowid] = [
                    'id' => $obj->rowid,
                    'ref' => $obj->ref,
                    'label' => $obj->label,
                    'type' => $obj->type,
                    'fk_parent' => $obj->fk_parent,
                ];
            }
            $this->db->free($resql);
        }
        return $hierarchy;
    }

    public function getFullPath($id)
    {
        $path = [];
        $current_id = $id;
        $max_loop = 10; // Prevent infinite loop
        $loop = 0;
        while ($current_id > 0 && $loop < $max_loop) {
            $location = new self($this->db);
            if ($location->fetch($current_id) > 0) {
                $path[] = $location->label;
                $current_id = $location->fk_parent;
            } else {
                break;
            }
            $loop++;
        }
        return implode(' > ', array_reverse($path));
    }
}
