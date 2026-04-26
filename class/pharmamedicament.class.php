<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';

/**
 * Class for PharmaMedicamentReference
 */
class PharmaMedicament extends CommonObject
{
    public $element = 'pharmamedicament';
    public $table_element = 'pharma_medicament_reference';
    public $ismultientitymanaged = 1;
    public $isextrafieldmanaged = 0;
    public $picto = 'product@pharmacie_stock';

    public $fields = [
        'rowid' => ['type'=>'integer', 'label'=>'TechnicalID', 'enabled'=>'1', 'position'=>1, 'notnull'=>1, 'visible'=>0, 'noteditable'=>'1', 'index'=>1, 'comment'=>"Id"],
        'cip13' => ['type'=>'varchar(13)', 'label'=>'CIP13', 'enabled'=>'1', 'position'=>10, 'notnull'=>1, 'visible'=>1, 'index'=>1, 'searchall'=>1, 'validate'=>'1'],
        'cip7' => ['type'=>'varchar(7)', 'label'=>'CIP7', 'enabled'=>'1', 'position'=>15, 'notnull'=>0, 'visible'=>1, 'searchall'=>1],
        'dci' => ['type'=>'varchar(255)', 'label'=>'DCI', 'enabled'=>'1', 'position'=>20, 'notnull'=>1, 'visible'=>1, 'searchall'=>1, 'validate'=>'1'],
        'nom_commercial' => ['type'=>'varchar(255)', 'label'=>'NomCommercial', 'enabled'=>'1', 'position'=>25, 'notnull'=>0, 'visible'=>1, 'searchall'=>1],
        'forme' => ['type'=>'varchar(100)', 'label'=>'FormePharmaceutique', 'enabled'=>'1', 'position'=>30, 'notnull'=>0, 'visible'=>1, 'searchall'=>1],
        'dosage' => ['type'=>'varchar(100)', 'label'=>'Dosage', 'enabled'=>'1', 'position'=>35, 'notnull'=>0, 'visible'=>1, 'searchall'=>1],
        'presentation' => ['type'=>'varchar(255)', 'label'=>'Presentation', 'enabled'=>'1', 'position'=>40, 'notnull'=>0, 'visible'=>1],
        'classe_atc' => ['type'=>'varchar(10)', 'label'=>'ClasseATC', 'enabled'=>'1', 'position'=>50, 'notnull'=>0, 'visible'=>1, 'index'=>1],
        'classe_thérapeutique' => ['type'=>'varchar(255)', 'label'=>'ClasseTherapeutique', 'enabled'=>'1', 'position'=>55, 'notnull'=>0, 'visible'=>1],
        'laboratoire' => ['type'=>'varchar(255)', 'label'=>'Laboratoire', 'enabled'=>'1', 'position'=>60, 'notnull'=>0, 'visible'=>1, 'searchall'=>1],
        'liste' => ['type'=>'varchar(10)', 'label'=>'Liste', 'enabled'=>'1', 'position'=>65, 'notnull'=>0, 'visible'=>1, 'arrayofkeyval'=>['I'=>'Liste I', 'II'=>'Liste II', 'III'=>'Liste III']],
        'taux_remboursement' => ['type'=>'varchar(20)', 'label'=>'TauxRemboursement', 'enabled'=>'1', 'position'=>70, 'notnull'=>0, 'visible'=>1],
        'code_fiscal' => ['type'=>'integer', 'label'=>'CodeFiscal', 'enabled'=>'1', 'position'=>75, 'notnull'=>0, 'visible'=>1, 'arrayofkeyval'=>['0'=>'Exonéré', '1'=>'Taux réduit 9%', '2'=>'Taux normal 18%']],
        'active' => ['type'=>'integer', 'label'=>'Active', 'enabled'=>'1', 'position'=>80, 'notnull'=>1, 'visible'=>2, 'default'=>'1', 'arrayofkeyval'=>['1'=>'Oui', '0'=>'Non']],
        'datec' => ['type'=>'datetime', 'label'=>'DateCreation', 'enabled'=>'1', 'position'=>500, 'notnull'=>1, 'visible'=>-2],
        'tms' => ['type'=>'timestamp', 'label'=>'DateModification', 'enabled'=>'1', 'position'=>501, 'notnull'=>0, 'visible'=>-2],
    ];

    public $rowid;
    public $cip13;
    public $cip7;
    public $dci;
    public $nom_commercial;
    public $forme;
    public $dosage;
    public $presentation;
    public $classe_atc;
    public $classe_thérapeutique;
    public $laboratoire;
    public $liste;
    public $taux_remboursement;
    public $code_fiscal;
    public $active;
    public $datec;
    public $tms;

    public function __construct(DoliDB $db)
    {
        global $conf;
        $this->db = $db;
    }

    public function create(User $user, $notrigger = false)
    {
        return $this->createCommon($user, $notrigger);
    }

    public function fetch($id, $ref = null)
    {
        return $this->fetchCommon($id, $ref);
    }

    public function update(User $user, $notrigger = false)
    {
        return $this->updateCommon($user, $notrigger);
    }

    public function delete(User $user, $notrigger = false)
    {
        return $this->deleteCommon($user, $notrigger);
    }

    public function fetchAll($sortorder = '', $sortfield = '', $limit = 0, $offset = 0, array $filter = array(), $filtermode = 'AND')
    {
        global $conf;
        $records = array();

        $sql = 'SELECT '.$this->getFieldList('t').' FROM '.MAIN_DB_PREFIX.$this->table_element.' as t';
        if ($this->ismultientitymanaged == 1) $sql .= ' WHERE t.entity IN ('.getEntity($this->table_element).')';
        else $sql .= ' WHERE 1 = 1';

        $sqlwhere = array();
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 't.rowid') {
                    $sqlwhere[] = $key.'='.$value;
                } elseif ($key == 'active') {
                    $sqlwhere[] = 't.active = '.((int) $value);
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

    public function getNomUrl($withpicto = 0, $option = '', $maxlength = 0, $notooltip = 0, $save_lastsearch_value = -1)
    {
        global $conf, $langs;
        $result = '';
        $label = $this->dci;
        if (!empty($this->nom_commercial)) {
            $label .= ' ('.$this->nom_commercial.')';
        }
        $url = dol_buildpath('/pharmacie_stock/medicament_card.php', 1).'?id='.$this->id;
        $linkstart = '<a href="'.$url.'">';
        $linkend = '</a>';
        $result .= $linkstart;
        if ($withpicto) $result .= img_object('', $this->picto);
        $result .= $label;
        $result .= $linkend;
        return $result;
    }
}
