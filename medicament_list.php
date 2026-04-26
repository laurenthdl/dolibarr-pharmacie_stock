<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/medicament_list.php
 * \ingroup    pharmacie_stock
 * \brief      List page for medicaments reference
 */

$res=0;
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include($_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php");
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include(substr($tmp, 0, ($i+1))."/main.inc.php");
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php");
if (! $res && file_exists("../main.inc.php")) $res=@include("../main.inc.php");
if (! $res && file_exists("../../main.inc.php")) $res=@include("../../main.inc.php");
if (! $res && file_exists("../../../main.inc.php")) $res=@include("../../../main.inc.php");
if (! $res) die("Include of main fails");

require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmamedicament.class.php';

$langs->loadLangs(array("pharmacie_stock@pharmacie_stock", "other"));

if (!$user->rights->pharmacie_stock->read) {
    accessforbidden();
}

$action = GETPOST('action', 'aZ09') ? GETPOST('action', 'aZ09') : 'view';
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');

$search_cip13 = GETPOST('search_cip13', 'alpha');
$search_dci = GETPOST('search_dci', 'alpha');
$search_nom_commercial = GETPOST('search_nom_commercial', 'alpha');
$search_forme = GETPOST('search_forme', 'alpha');
$search_classe_atc = GETPOST('search_classe_atc', 'alpha');
$search_laboratoire = GETPOST('search_laboratoire', 'alpha');
$search_active = GETPOST('search_active', 'int');

$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page == -1) { $page = 0; }
$offset = $limit * $page;

$object = new PharmaMedicament($db);

if (!$sortfield) {
    reset($object->fields);
    $sortfield = key($object->fields);
}
if (!$sortorder) {
    $sortorder = "ASC";
}

$arrayfields = array();
foreach ($object->fields as $key => $val) {
    if (!empty($val['visible'])) {
        $visible = (int) dol_eval($val['visible'], 1);
        $arrayfields['t.'.$key] = array('label'=>$val['label'], 'checked'=>(($visible < 0) ? 0 : 1), 'enabled'=>(abs($visible) != 3 && dol_eval($val['enabled'], 1)), 'position'=>$val['position']);
    }
}

if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
    $search_cip13 = '';
    $search_dci = '';
    $search_nom_commercial = '';
    $search_forme = '';
    $search_classe_atc = '';
    $search_laboratoire = '';
    $search_active = '';
    $toselect = array();
}

if (GETPOST('cancel', 'alpha')) { $action = 'list'; $massaction = ''; }
if (!GETPOST('confirmmassaction', 'alpha') && $massaction != 'presend' && $massaction != 'confirm_presend') { $massaction = ''; }

if ($action == 'delete' && $confirm == 'yes') {
    $id = GETPOST('id', 'int');
    $objecttmp = new PharmaMedicament($db);
    $result = $objecttmp->fetch($id);
    if ($result > 0) {
        $result = $objecttmp->delete($user);
        if ($result > 0) {
            setEventMessages($langs->trans("MedicamentDeleted"), null, 'mesgs');
            header("Location: ".$_SERVER["PHP_SELF"]);
            exit;
        }
    }
}

$sql = 'SELECT ';
$sql .= $object->getFieldList('t');
$sql .= ' FROM '.MAIN_DB_PREFIX.$object->table_element.' as t';
$sql .= ' WHERE 1 = 1';
if ($search_cip13) {
    $sql .= natural_search('t.cip13', $search_cip13);
}
if ($search_dci) {
    $sql .= natural_search('t.dci', $search_dci);
}
if ($search_nom_commercial) {
    $sql .= natural_search('t.nom_commercial', $search_nom_commercial);
}
if ($search_forme) {
    $sql .= natural_search('t.forme', $search_forme);
}
if ($search_classe_atc) {
    $sql .= natural_search('t.classe_atc', $search_classe_atc);
}
if ($search_laboratoire) {
    $sql .= natural_search('t.laboratoire', $search_laboratoire);
}
if ($search_active != '') {
    $sql .= ' AND t.active = '.((int) $search_active);
}

$nbtotalofrecords = '';
if (empty($conf->global->MAIN_DISABLE_FULL_SCANLIST)) {
    $resql = $db->query($sql);
    $nbtotalofrecords = $db->num_rows($resql);
    if (($page * $limit) > $nbtotalofrecords) {
        $page = 0;
        $offset = 0;
    }
}

$sql .= $db->order($sortfield, $sortorder);
if ($limit) {
    $sql .= $db->plimit($limit + 1, $offset);
}

$resql = $db->query($sql);
if (!$resql) {
    dol_print_error($db);
    exit;
}

$num = $db->num_rows($resql);

llxHeader('', $langs->trans('MedicamentsReference'), '');

$arrayofselected = is_array($toselect) ? $toselect : array();

$param = '';
if ($limit > 0 && $limit != $conf->liste_limit) $param .= '&limit='.urlencode($limit);
if ($search_cip13) $param .= '&search_cip13='.urlencode($search_cip13);
if ($search_dci) $param .= '&search_dci='.urlencode($search_dci);
if ($search_nom_commercial) $param .= '&search_nom_commercial='.urlencode($search_nom_commercial);
if ($search_forme) $param .= '&search_forme='.urlencode($search_forme);
if ($search_classe_atc) $param .= '&search_classe_atc='.urlencode($search_classe_atc);
if ($search_laboratoire) $param .= '&search_laboratoire='.urlencode($search_laboratoire);
if ($search_active != '') $param .= '&search_active='.urlencode($search_active);

$arrayofmassactions = array();
if ($user->rights->pharmacie_stock->delete) $arrayofmassactions['predelete'] = img_picto('', 'delete', 'class="pictofixedwidth"').$langs->trans("Delete");
if (in_array($massaction, array('presend', 'predelete'))) $arrayofmassactions = array();
$massactionbutton = $form->selectMassAction('', $arrayofmassactions);

$newcardbutton = '';
$newcardbutton .= dolGetButtonTitle($langs->trans('NewMedicament'), '', 'fa fa-plus-circle', dol_buildpath('/pharmacie_stock/medicament_card.php', 1).'?action=create', '', $user->rights->pharmacie_stock->write);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';

print_barre_liste($langs->trans('MedicamentsReference'), $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'product', 0, $newcardbutton, '', $limit, 0, 0, 1);

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottom liste'.($moreforfilter ? " listwithfilterbefore" : "").'">';

print '<tr class="liste_titre_filter">';
foreach ($object->fields as $key => $val) {
    if (!empty($arrayfields['t.'.$key]['checked'])) {
        print '<td>';
        if ($key == 'active') {
            print $form->selectarray('search_active', $object->fields['active']['arrayofkeyval'], $search_active, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth100');
        } else {
            print '<input type="text" class="flat maxwidth75" name="search_'.$key.'" value="'.dol_escape_htmltag($search_arr[$key] ?? '').'">';
        }
        print '</td>';
    }
}
print '<td class="liste_titre center">';
print $form->showFilterButtons();
print '</td>';
print '</tr>';

print '<tr class="liste_titre">';
foreach ($object->fields as $key => $val) {
    if (!empty($arrayfields['t.'.$key]['checked'])) {
        print getTitleFieldOfList($val['label'], 0, $_SERVER['PHP_SELF'], 't.'.$key, '', $param, '', $sortfield, $sortorder, '')."\n";
    }
}
print getTitleFieldOfList('', 0, $_SERVER["PHP_SELF"], '', '', '', 'align="center"', $sortfield, $sortorder, '')."\n";
print '</tr>';

$i = 0;
while ($i < min($num, $limit)) {
    $obj = $db->fetch_object($resql);
    if (empty($obj)) break;

    $object->id = $obj->rowid;
    $object->cip13 = $obj->cip13;
    $object->dci = $obj->dci;
    $object->nom_commercial = $obj->nom_commercial;
    $object->forme = $obj->forme;
    $object->dosage = $obj->dosage;
    $object->classe_atc = $obj->classe_atc;
    $object->laboratoire = $obj->laboratoire;
    $object->active = $obj->active;

    print '<tr class="oddeven">';
    foreach ($object->fields as $key => $val) {
        if (!empty($arrayfields['t.'.$key]['checked'])) {
            print '<td>';
            if ($key == 'active') {
                print $object->active ? $langs->trans("Yes") : $langs->trans("No");
            } elseif ($key == 'cip13') {
                print $object->getNomUrl(1);
            } else {
                print $obj->$key;
            }
            print '</td>';
        }
    }

    print '<td class="nowrap center">';
    if ($massactionbutton || $massaction) {
        $selected = 0;
        if (in_array($obj->rowid, $arrayofselected)) $selected = 1;
        print '<input id="cb'.$obj->rowid.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$obj->rowid.'"'.($selected ? ' checked="checked"' : '').'>';
    }
    print '</td>';
    print '</tr>';

    $i++;
}

if ($num == 0) {
    $colspan = 1;
    foreach ($arrayfields as $key => $val) { if (!empty($val['checked'])) $colspan++; }
    print '<tr><td colspan="'.$colspan.'"><span class="opacitymedium">'.$langs->trans("NoRecordFound").'</span></td></tr>';
}

$db->free($resql);
print '</table>';
print '</div>';
print '</form>';

llxFooter();
$db->close();
