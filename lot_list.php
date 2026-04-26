<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/lot_list.php
 * \ingroup    pharmacie_stock
 * \brief      List page for pharma lots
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

require_once DOL_DOCUMENT_ROOT.'/core/class/html.formcompany.class.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/date.lib.php';
require_once DOL_DOCUMENT_ROOT.'/core/lib/company.lib.php';
require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalot.class.php';

// Load translation files required by the page
$langs->loadLangs(array("pharmacie_stock@pharmacie_stock", "other"));

// Get parameters
$action     = GETPOST('action', 'aZ09') ? GETPOST('action', 'aZ09') : 'view';
$massaction = GETPOST('massaction', 'alpha');
$show_files = GETPOST('show_files', 'int');
$confirm    = GETPOST('confirm', 'alpha');
$toselect   = GETPOST('toselect', 'array');

$search_ref = GETPOST('search_ref', 'alpha');
$search_num_lot = GETPOST('search_num_lot', 'alpha');
$search_fk_product = GETPOST('search_fk_product', 'int');
$search_date_peremption_start = GETPOST('search_date_peremption_start', 'date');
$search_date_peremption_end = GETPOST('search_date_peremption_end', 'date');
$search_status = GETPOST('search_status', 'int');
$search_fk_warehouse = GETPOST('search_fk_warehouse', 'int');
$search_fk_location = GETPOST('search_fk_location', 'int');

$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST("page", 'int');
if (empty($page) || $page == -1) { $page = 0; }
$offset = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;

// Security check
if (!$user->rights->pharmacie_stock->lot->read) {
    accessforbidden();
}

// Initialize technical objects
$object = new PharmaLot($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->pharmacie_stock->dir_output . '/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array('pharmalotlist'));

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);
$search_array_options = $extrafields->getOptionalsFromPost($object->table_element, '', 'search_');

// Default sort order (if not yet defined by previous clicking)
if (!$sortfield) {
    reset($object->fields);
    $sortfield = key($object->fields);
}
if (!$sortorder) {
    $sortorder = "ASC";
}

// Definition of fields for list
$arrayfields = array();
foreach ($object->fields as $key => $val) {
    if (!empty($val['visible'])) {
        $visible = (int) dol_eval($val['visible'], 1);
        $arrayfields['t.'.$key] = array('label'=>$val['label'], 'checked'=>(($visible < 0) ? 0 : 1), 'enabled'=>(abs($visible) != 3 && dol_eval($val['enabled'], 1)), 'position'=>$val['position']);
    }
}

// List of fields to search into when doing a "search in all"
$fieldstosearchall = array();
foreach ($object->fields as $key => $val) {
    if (!empty($val['searchall'])) {
        $fieldstosearchall['t.'.$key] = $val['label'];
    }
}

// Definition of array of fields for columns
$arrayfields['product.label'] = array('type'=>'integer:Product:product/class/product.class.php:1', 'label'=>'Produit', 'enabled'=>1, 'visible'=>1, 'checked'=>1, 'position'=>21);
$arrayfields['warehouse.label'] = array('type'=>'integer:Entrepot:product/stock/class/entrepot.class.php:1', 'label'=>'Entrepôt', 'enabled'=>1, 'visible'=>1, 'checked'=>1, 'position'=>71);

// Purge search criteria
if (GETPOST('button_removefilter_x', 'alpha') || GETPOST('button_removefilter.x', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
    $search_ref = '';
    $search_num_lot = '';
    $search_fk_product = '';
    $search_date_peremption_start = '';
    $search_date_peremption_end = '';
    $search_status = '';
    $search_fk_warehouse = '';
    $search_fk_location = '';
    $toselect = array();
    $search_array_options = array();
}

// Actions
if (GETPOST('cancel', 'alpha')) { $action = 'list'; $massaction = ''; }
if (!GETPOST('confirmmassaction', 'alpha') && $massaction != 'presend' && $massaction != 'confirm_presend') { $massaction = ''; }

include DOL_DOCUMENT_ROOT.'/core/actions_massactions.inc.php';

if ($action == 'delete' && $confirm == 'yes') {
    $id = GETPOST('id', 'int');
    $objecttmp = new PharmaLot($db);
    $result = $objecttmp->fetch($id);
    if ($result > 0) {
        $result = $objecttmp->delete($user);
        if ($result > 0) {
            setEventMessages($langs->trans("LotDeleted"), null, 'mesgs');
            header("Location: ".$_SERVER["PHP_SELF"]);
            exit;
        } else {
            setEventMessages($objecttmp->error, $objecttmp->errors, 'errors');
        }
    }
}

// Build SQL request
$sql = 'SELECT ';
$sql .= $object->getFieldList('t');
$sql .= ', p.label as product_label, e.label as warehouse_label';
$sql .= ' FROM '.MAIN_DB_PREFIX.$object->table_element.' as t';
$sql .= ' LEFT JOIN '.MAIN_DB_PREFIX.'product as p ON p.rowid = t.fk_product';
$sql .= ' LEFT JOIN '.MAIN_DB_PREFIX.'entrepot as e ON e.rowid = t.fk_warehouse';

$sql .= ' WHERE 1 = 1';
if ($search_ref) {
    $sql .= natural_search('t.ref', $search_ref);
}
if ($search_num_lot) {
    $sql .= natural_search('t.num_lot', $search_num_lot);
}
if ($search_fk_product) {
    $sql .= ' AND t.fk_product = '.((int) $search_fk_product);
}
if ($search_date_peremption_start) {
    $sql .= " AND t.date_peremption >= '".$db->idate($search_date_peremption_start)."'";
}
if ($search_date_peremption_end) {
    $sql .= " AND t.date_peremption <= '".$db->idate($search_date_peremption_end)."'";
}
if ($search_status != '') {
    $sql .= ' AND t.status = '.((int) $search_status);
}
if ($search_fk_warehouse) {
    $sql .= ' AND t.fk_warehouse = '.((int) $search_fk_warehouse);
}
if ($search_fk_location) {
    $sql .= ' AND t.fk_location = '.((int) $search_fk_location);
}

// Add where from hooks
$parameters = array();
$reshook = $hookmanager->executeHooks('printFieldListWhere', $parameters, $object);
$sql .= $hookmanager->resPrint;

// Count total nb of records
$nbtotalofrecords = '';
if (empty($conf->global->MAIN_DISABLE_FULL_SCANLIST)) {
    $resql = $db->query($sql);
    $nbtotalofrecords = $db->num_rows($resql);
    if (($page * $limit) > $nbtotalofrecords) {
        $page = 0;
        $offset = 0;
    }
}

// Complete request and execute it with limit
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

// Direct jump if only one record found
if ($num == 1 && !empty($conf->global->MAIN_SEARCH_DIRECT_OPEN_IF_ONLY_ONE) && $search_all) {
    $obj = $db->fetch_object($resql);
    $id = $obj->rowid;
    header("Location: ".dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?id='.$id);
    exit;
}

// Output page
// ----------------------------------------------------------------

llxHeader('', $langs->trans('PharmaLots'), '');

$arrayofselected = is_array($toselect) ? $toselect : array();

$param = '';
if (!empty($contextpage) && $contextpage != $_SERVER["PHP_SELF"]) $param .= '&contextpage='.urlencode($contextpage);
if ($limit > 0 && $limit != $conf->liste_limit) $param .= '&limit='.urlencode($limit);
if ($search_ref) $param .= '&search_ref='.urlencode($search_ref);
if ($search_num_lot) $param .= '&search_num_lot='.urlencode($search_num_lot);
if ($search_fk_product) $param .= '&search_fk_product='.urlencode($search_fk_product);
if ($search_date_peremption_start) $param .= '&search_date_peremption_start='.urlencode($search_date_peremption_start);
if ($search_date_peremption_end) $param .= '&search_date_peremption_end='.urlencode($search_date_peremption_end);
if ($search_status != '') $param .= '&search_status='.urlencode($search_status);
if ($search_fk_warehouse) $param .= '&search_fk_warehouse='.urlencode($search_fk_warehouse);
if ($search_fk_location) $param .= '&search_fk_location='.urlencode($search_fk_location);
if ($optioncss != '') $param .= '&optioncss='.urlencode($optioncss);

// Add $param from extra fields
include DOL_DOCUMENT_ROOT.'/core/tpl/extrafields_list_search_param.tpl.php';

// List of mass actions available
$arrayofmassactions = array(
    //'presend'=>$langs->trans("SendByMail"),
    //'builddoc'=>$langs->trans("PDFMerge"),
);
if ($user->rights->pharmacie_stock->delete) $arrayofmassactions['predelete'] = img_picto('', 'delete', 'class="pictofixedwidth"').$langs->trans("Delete");
if (in_array($massaction, array('presend', 'predelete'))) $arrayofmassactions = array();
$massactionbutton = $form->selectMassAction('', $arrayofmassactions);

$newcardbutton = '';
$newcardbutton .= dolGetButtonTitle($langs->trans('NewLot'), '', 'fa fa-plus-circle', dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?action=create', '', $user->rights->pharmacie_stock->write);

print '<form method="POST" id="searchFormList" action="'.$_SERVER["PHP_SELF"].'">';
if ($optioncss != '') print '<input type="hidden" name="optioncss" value="'.$optioncss.'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="formfilteraction" id="formfilteraction" value="list">';
print '<input type="hidden" name="action" value="list">';
print '<input type="hidden" name="sortfield" value="'.$sortfield.'">';
print '<input type="hidden" name="sortorder" value="'.$sortorder.'">';
print '<input type="hidden" name="page" value="'.$page.'">';
print '<input type="hidden" name="contextpage" value="'.$contextpage.'">';

print_barre_liste($langs->trans('PharmaLots'), $page, $_SERVER["PHP_SELF"], $param, $sortfield, $sortorder, $massactionbutton, $num, $nbtotalofrecords, 'pharma', 0, $newcardbutton, '', $limit, 0, 0, 1);

include DOL_DOCUMENT_ROOT.'/core/tpl/massactions_pre.tpl.php';

if ($search_all) {
    foreach ($fieldstosearchall as $key => $val) $fieldstosearchall[$key] = $langs->trans($val);
    print '<div class="divsearchfieldfilter">'.$langs->trans("FilterOnInto", $search_all).join(', ', $fieldstosearchall).'</div>';
}

$moreforfilter = '';

$parameters = array();
$reshook = $hookmanager->executeHooks('printFieldPreListTitle', $parameters, $object);
if (empty($reshook)) $moreforfilter .= $hookmanager->resPrint;
else $moreforfilter = $hookmanager->resPrint;

if (!empty($moreforfilter)) {
    print '<div class="liste-titre liste-titre-by-div centpercent">';
    print $moreforfilter;
    print '</div>';
}

$varpage = empty($contextpage) ? $_SERVER["PHP_SELF"] : $contextpage;
$selectedfields = $form->multiSelectArrayWithCheckbox('selectedfields', $arrayfields, $varpage);
$selectedfields .= (count($arrayofmassactions) ? $form->showCheckAddButtons('checkforselect', 1) : '');

print '<div class="div-table-responsive">';
print '<table class="tagtable nobottom liste'.($moreforfilter ? " listwithfilterbefore" : "").'">';

// Fields title search
// ----------------------------------------------------------------
print '<tr class="liste_titre_filter">';
foreach ($object->fields as $key => $val) {
    $cssforfield = (empty($val['csslist']) ? (empty($val['css']) ? '' : $val['css']) : $val['csslist']);
    if ($key == 'status') $cssforfield .= ($cssforfield ? ' ' : '').'center';
    if (!empty($arrayfields['t.'.$key]['checked'])) {
        print '<td class="liste_titre'.($cssforfield ? ' '.$cssforfield : '').'">';
        if (!empty($val['search'])) {
            if ($key == 'fk_product') {
                print $form->select_produits($search_fk_product, 'search_fk_product', '', 0, 0, 1, 2, '', 0, array(), 0, '1', 0, 'maxwidth200', 0, '', null, 1);
            } elseif ($key == 'fk_warehouse') {
                print $formproduct->selectWarehouses($search_fk_warehouse, 'search_fk_warehouse', '', 1, 0, 0, '', 0, 0, array(), 'maxwidth200');
            } elseif ($key == 'status') {
                print $form->selectarray('search_status', $object->fields['status']['arrayofkeyval'], $search_status, 1, 0, 0, '', 0, 0, 0, '', 'maxwidth100');
            } elseif ($key == 'date_peremption') {
                print '<div class="nowrap">';
                print $form->selectDate($search_date_peremption_start, 'search_date_peremption_start', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('From'));
                print '</div>';
                print '<div class="nowrap">';
                print $form->selectDate($search_date_peremption_end, 'search_date_peremption_end', 0, 0, 1, '', 1, 0, 0, '', '', '', '', 1, '', $langs->trans('to'));
                print '</div>';
            } else {
                print '<input type="text" class="flat maxwidth75" name="search_'.$key.'" value="'.dol_escape_htmltag($search_arr[$key] ?? '').'">';
            }
        }
        print '</td>';
    }
}
print '<td class="liste_titre center">';
$searchpicto = $form->showFilterButtons();
print $searchpicto;
print '</td>';
print '</tr>';

// Fields title
// ----------------------------------------------------------------
print '<tr class="liste_titre">';
foreach ($object->fields as $key => $val) {
    $cssforfield = (empty($val['csslist']) ? (empty($val['css']) ? '' : $val['css']) : $val['csslist']);
    if ($key == 'status') $cssforfield .= ($cssforfield ? ' ' : '').'center';
    if (!empty($arrayfields['t.'.$key]['checked'])) {
        print getTitleFieldOfList($val['label'], 0, $_SERVER['PHP_SELF'], 't.'.$key, '', $param, ($cssforfield ? 'class="'.$cssforfield.'"' : ''), $sortfield, $sortorder, ($cssforfield ? $cssforfield.' ' : ''))."\n";
    }
}
print getTitleFieldOfList($selectedfields, 0, $_SERVER["PHP_SELF"], '', '', '', 'align="center"', $sortfield, $sortorder, 'maxwidthsearch ')."\n";
print '</tr>';

// Loop on record
// ----------------------------------------------------------------
$i = 0;
$totalarray = array();
$totalarray['nbfield'] = 0;
while ($i < min($num, $limit)) {
    $obj = $db->fetch_object($resql);

    if (empty($obj)) break;

    $object->id = $obj->rowid;
    $object->ref = $obj->ref;
    $object->fk_product = $obj->fk_product;
    $object->num_lot = $obj->num_lot;
    $object->date_fabrication = $obj->date_fabrication;
    $object->date_peremption = $obj->date_peremption;
    $object->quantity = $obj->quantity;
    $object->fk_warehouse = $obj->fk_warehouse;
    $object->fk_location = $obj->fk_location;
    $object->status = $obj->status;
    $object->commentaire = $obj->commentaire;
    $object->fk_user_creat = $obj->fk_user_creat;
    $object->datec = $obj->datec;
    $object->tms = $obj->tms;

    print '<tr class="oddeven">';

    foreach ($object->fields as $key => $val) {
        $cssforfield = (empty($val['csslist']) ? (empty($val['css']) ? '' : $val['css']) : $val['csslist']);
        if (in_array($val['type'], array('date', 'datetime', 'timestamp'))) $cssforfield .= ($cssforfield ? ' ' : '').'center';
        elseif ($key == 'status') $cssforfield .= ($cssforfield ? ' ' : '').'center';
        elseif ($key == 'ref') $cssforfield .= ($cssforfield ? ' ' : '').'nowrap';

        if (!empty($arrayfields['t.'.$key]['checked'])) {
            print '<td'.($cssforfield ? ' class="'.$cssforfield.'"' : '').'>';
            if ($key == 'status') {
                print $object->getLibStatut(5);
            } elseif ($key == 'fk_product') {
                $producttmp = new Product($db);
                $producttmp->fetch($obj->fk_product);
                print $producttmp->getNomUrl(1);
            } elseif ($key == 'fk_warehouse') {
                $warehousetmp = new Entrepot($db);
                $warehousetmp->fetch($obj->fk_warehouse);
                print $warehousetmp->getNomUrl(1);
            } elseif ($key == 'fk_location') {
                $locationtmp = new PharmaLocation($db);
                $locationtmp->fetch($obj->fk_location);
                print $locationtmp->getNomUrl(1);
            } elseif ($key == 'date_peremption') {
                print dol_print_date($db->jdate($obj->date_peremption), 'day');
                // Alert if expired or close to expiration
                $date_peremption = $db->jdate($obj->date_peremption);
                $now = dol_now();
                $alert_days = !empty($conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS) ? $conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS : 30;
                if ($date_peremption < $now) {
                    print ' '.img_picto($langs->trans("Expired"), 'warning', 'class="pictowarning"');
                } elseif ($date_peremption < ($now + ($alert_days * 86400))) {
                    print ' '.img_picto($langs->trans("AlerteExpiration"), 'info', 'class="pictoinfo"');
                }
            } elseif ($key == 'quantity') {
                print price($obj->quantity, 0, '', 0, 0);
            } elseif ($key == 'ref') {
                print $object->getNomUrl(1);
            } else {
                print $obj->$key;
            }
            print '</td>';
            if (!$i) $totalarray['nbfield']++;
        }
    }

    // Action column
    print '<td class="nowrap center">';
    if ($massactionbutton || $massaction) {
        $selected = 0;
        if (in_array($obj->rowid, $arrayofselected)) $selected = 1;
        print '<input id="cb'.$obj->rowid.'" class="flat checkforselect" type="checkbox" name="toselect[]" value="'.$obj->rowid.'"'.($selected ? ' checked="checked"' : '').'>';
    }
    print '</td>';
    if (!$i) $totalarray['nbfield']++;

    print '</tr>';

    $i++;
}

// Show total line
include DOL_DOCUMENT_ROOT.'/core/tpl/list_print_total.tpl.php';

// If no record found
if ($num == 0) {
    $colspan = 1;
    foreach ($arrayfields as $key => $val) { if (!empty($val['checked'])) $colspan++; }
    print '<tr><td colspan="'.$colspan.'"><span class="opacitymedium">'.$langs->trans("NoRecordFound").'</span></td></tr>';
}

$db->free($resql);

print '</table>';
print '</div>';
print '</form>';

// End of page
llxFooter();
$db->close();
