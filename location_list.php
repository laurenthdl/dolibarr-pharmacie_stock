<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/location_list.php
 * \ingroup    pharmacie_stock
 * \brief      List page for pharma locations
 */

// Load Dolibarr environment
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

require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalocation.class.php';

$langs->loadLangs(array("pharmacie_stock@pharmacie_stock", "other"));

if (!$user->rights->pharmacie_stock->location->read) {
    accessforbidden();
}

$action = GETPOST('action', 'aZ09') ? GETPOST('action', 'aZ09') : 'view';
$massaction = GETPOST('massaction', 'alpha');
$confirm = GETPOST('confirm', 'alpha');
$toselect = GETPOST('toselect', 'array');

$search_ref = GETPOST('search_ref', 'alpha');
$search_label = GETPOST('search_label', 'alpha');
$search_type = GETPOST('search_type', 'alpha');
$search_status = GETPOST('search_status', 'int');

$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page == -1) { $page = 0; }
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;

$object = new PharmaLocation($db);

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
    $search_ref = '';
    $search_label = '';
    $search_type = '';
    $search_status = '';
    $toselect = array();
}

if (GETPOST('cancel', 'alpha')) { $action = 'list'; $massaction = ''; }
if (!GETPOST('confirmmassaction', 'alpha') && $massaction != 'presend' && $massaction != 'confirm_presend') { $massaction = ''; }

if ($action == 'delete' && $confirm == 'yes') {
    $id = GETPOST('id', 'int');
    $objecttmp = new PharmaLocation($db);
    $result = $objecttmp->fetch($id);
    if ($result > 0) {
        $result = $objecttmp->delete($user);
        if ($result > 0) {
            setEventMessages($langs->trans("LocationDeleted"), null, 'mesgs');
            header("Location: ".$_SERVER["PHP_SELF"]);
            exit;
        }
    }
}

$sql = 'SELECT ';
$sql .= $object->getFieldList('t');
$sql .= ' FROM '.MAIN_DB_PREFIX.$object->table_element.' as t';
$sql .= ' WHERE 1 = 1';
if ($search_ref) {
    $sql .= natural_search('t.ref', $search_ref);
}
if ($search_label) {
    $sql .= natural_search('t.label', $search_label);
}
if ($search_type) {
    $sql .= " AND t.type = '" . $db->escape($search_type) . "'";
}
if ($search_status != '') {
    $sql .= ' AND t.status = '.((int) $search_status);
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

llxHeader('', $langs->trans('PharmaLocations'), '');

$arrayofselected = is_array($toselect) ? $toselect : array();

$param = '';
if ($limit > 0 && $limit != $conf->liste_limit) $param .= '&limit='.urlencode($limit);
if ($search_ref) $param .= '&search_ref='.urlencode($search_ref);
if ($search_label) $param .= '&search_label='.urlencode($search_label);
if ($search_type) $param .= '&search_type='.urlencode($search_type);
if ($search_status != '') $param .= '&search_status='.urlencode($search_status);

$arrayofmassactions = array();
if ($user->rights->pharmacie_stock->delete) $arrayofmassactions['predelete'] = img_picto('', 'delete', 'class="pictofixedwidth"').$langs->trans("Delete");
if (in_array($massaction, array('presend', 'predelete'))) $arrayofmassactions = array();
$massactionbutton = $form->selectMassAction('', $arrayofmassactions);

$newcardbutton = '';
$newcardbutton .= dolGetButtonTitle($langs->trans('NewLocation'), '', 'fa fa-plus-circle', dol_buildpath('/pharmacie_stock/location_card.php', 1).'?action=create', '', $user->rights->pharmacie_stock->write);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';

print_barre_liste($langs->trans('PharmaLocations'), $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'pharma', 0, $newcardbutton, '', $limit, 0, 0, 1);

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottom liste'.($moreforfilter ? " listwithfilterbefore" : "").'">';

print '<tr class="liste_titre_filter">';
foreach ($object->fields as $key => $val) {
    if (!empty($arrayfields['t.'.$key]['checked'])) {
        print '<td>';
        if ($key == 'type') {
            print $form->selectarray('search_type', $object->fields['type']['arrayofkeyval'], $search_type, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth100');
        } elseif ($key == 'status') {
            print $form->selectarray('search_status', $object->fields['status']['arrayofkeyval'], $search_status, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth100');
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
    $object->ref = $obj->ref;
    $object->label = $obj->label;
    $object->type = $obj->type;
    $object->fk_parent = $obj->fk_parent;
    $object->status = $obj->status;

    print '<tr class="oddeven">';
    foreach ($object->fields as $key => $val) {
        if (!empty($arrayfields['t.'.$key]['checked'])) {
            print '<td>';
            if ($key == 'status') {
                print $object->getLibStatut(5);
            } elseif ($key == 'type') {
                print $object->fields['type']['arrayofkeyval'][$object->type] ?? $object->type;
            } elseif ($key == 'ref') {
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
