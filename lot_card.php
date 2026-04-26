<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/lot_card.php
 * \ingroup    pharmacie_stock
 * \brief      Card page for pharma lot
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
require_once DOL_DOCUMENT_ROOT.'/core/class/html.formfile.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/class/product.class.php';
require_once DOL_DOCUMENT_ROOT.'/product/stock/class/entrepot.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalot.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalocation.class.php';

// Load translation files required by the page
$langs->loadLangs(array("pharmacie_stock@pharmacie_stock", "other"));

// Get parameters
$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

// Initialize technical objects
$object = new PharmaLot($db);
$extrafields = new ExtraFields($db);
$diroutputmassaction = $conf->pharmacie_stock->dir_output.'/temp/massgeneration/'.$user->id;
$hookmanager->initHooks(array('pharmalotcard', 'globalcard'));

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

// Load object
if ($id > 0 || !empty($ref)) {
    $ret = $object->fetch($id, $ref);
    if ($ret > 0) {
        $id = $object->id;
    }
}

// Security check
if (!empty($user->socid)) $socid = $user->socid;
$isdraft = (($object->status == $object::STATUS_VALID) ? 0 : 1);
$result = restrictedArea($user, 'pharmacie_stock', $object->id, '', '', 'fk_soc', 'rowid', $isdraft);

if (!$user->rights->pharmacie_stock->lot->read) {
    accessforbidden();
}

/*
 * Actions
 */

$parameters = array();
$reshook = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($reshook < 0) setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');

if (empty($reshook)) {
    $error = 0;

    $backurlforlist = dol_buildpath('/pharmacie_stock/lot_list.php', 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) $backtopage = $backurlforlist;
            else $backtopage = dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?id='.($id > 0 ? $id : '__ID__');
        }
    }

    if ($cancel) {
        if (!empty($backtopage)) {
            header("Location: ".$backtopage);
            exit;
        }
        $action = '';
    }

    // Action to add record
    if ($action == 'add' && !$cancel) {
        foreach ($object->fields as $key => $val) {
            if ($val['noteditable']) continue;
            if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;

            $value = GETPOST($key, 'alpha');
            if ($val['type'] == 'real') $value = GETPOST($key, 'int');
            if ($val['type'] == 'date') {
                $value = dol_mktime(12, 0, 0, GETPOST($key.'month', 'int'), GETPOST($key.'day', 'int'), GETPOST($key.'year', 'int'));
                if (empty($value) && GETPOST($key.'month', 'int') == '' && GETPOST($key.'day', 'int') == '' && GETPOST($key.'year', 'int') == '') {
                    $value = '';
                }
            }
            if ($val['type'] == 'integer' || $val['type'] == 'integer:') $value = GETPOST($key, 'int');

            $object->$key = $value;
        }

        // Test if ref is already used
        if (empty($object->ref)) {
            $error++;
            setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("Ref")), null, 'errors');
        }

        if (!$error) {
            $result = $object->create($user);
            if ($result > 0) {
                $id = $result;
                if (!empty($backtopage)) {
                    $backtopage = preg_replace('/--IDFORBACKTOPAGE--/', $object->id, $backtopage);
                    $backtopage = preg_replace('/__ID__/', $object->id, $backtopage);
                    header("Location: ".$backtopage);
                    exit;
                }
            } else {
                if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
                else setEventMessages($object->error, null, 'errors');
                $action = 'create';
            }
        } else {
            $action = 'create';
        }
    }

    // Action to update record
    if ($action == 'update' && !$cancel) {
        foreach ($object->fields as $key => $val) {
            if ($val['noteditable']) continue;
            if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;

            $value = GETPOST($key, 'alpha');
            if ($val['type'] == 'real') $value = GETPOST($key, 'int');
            if ($val['type'] == 'date') {
                $value = dol_mktime(12, 0, 0, GETPOST($key.'month', 'int'), GETPOST($key.'day', 'int'), GETPOST($key.'year', 'int'));
                if (empty($value) && GETPOST($key.'month', 'int') == '' && GETPOST($key.'day', 'int') == '' && GETPOST($key.'year', 'int') == '') {
                    $value = '';
                }
            }
            if ($val['type'] == 'integer' || $val['type'] == 'integer:') $value = GETPOST($key, 'int');

            $object->$key = $value;
        }

        if (!$error) {
            $result = $object->update($user);
            if ($result > 0) {
                $action = 'view';
            } else {
                if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
                else setEventMessages($object->error, null, 'errors');
                $action = 'edit';
            }
        } else {
            $action = 'edit';
        }
    }

    // Action to delete
    if ($action == 'confirm_delete') {
        $result = $object->delete($user);
        if ($result > 0) {
            header("Location: ".$backurlforlist);
            exit;
        } else {
            if (!empty($object->errors)) setEventMessages(null, $object->errors, 'errors');
            else setEventMessages($object->error, null, 'errors');
        }
    }
}

/*
 * View
 */

$title = $langs->trans("PharmaLot");
$help_url = '';
llxHeader('', $title, $help_url);

// Part to create
if ($action == 'create') {
    print load_fiche_titre($langs->trans('NewLot'), '', 'pharma@pharmacie_stock');

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head(array(), '');

    print '<table class="border centpercent tableforfieldcreate">';

    foreach ($object->fields as $key => $val) {
        if ($val['noteditable']) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif', 'status'))) continue;

        print '<tr>';
        print '<td'.(empty($val['css'])?'':' class="'.$val['css'].'"').'>';
        print $langs->trans($val['label']);
        if (!empty($val['help'])) print $form->textwithpicto('', $langs->trans($val['help']));
        if ($val['notnull'] > 0) print ' <span class="fieldrequired">*</span>';
        print '</td>';
        print '<td>';

        if ($val['type'] == 'integer:Product:product/class/product.class.php:1') {
            print $form->select_produits(GETPOST($key, 'int'), $key, '', 0, 0, 1, 2, '', 0, array(), 0, '1', 0, 'minwidth200', 0, '', null, 1);
        } elseif ($val['type'] == 'integer:Entrepot:product/stock/class/entrepot.class.php:1') {
            print $formproduct->selectWarehouses(GETPOST($key, 'int'), $key, '', 1, 0, 0, '', 0, 0, array(), 'minwidth200');
        } elseif ($val['type'] == 'integer:PharmaLocation:pharmacie_stock/class/pharmalocation.class.php:1') {
            print $form->selectForForms('PharmaLocation:pharmacie_stock/class/pharmalocation.class.php', $key, GETPOST($key, 'int'), 1, '', '', 'minwidth200');
        } elseif ($val['type'] == 'date') {
            print $form->selectDate(GETPOST($key, 'int'), $key, 0, 0, 1, '', 1, 1);
        } elseif ($val['type'] == 'real') {
            print '<input class="flat" type="number" name="'.$key.'" value="'.GETPOST($key, 'alpha').'">';
        } elseif ($val['type'] == 'html') {
            include_once DOL_DOCUMENT_ROOT.'/core/class/doleditor.class.php';
            $doleditor = new DolEditor($key, GETPOST($key, 'restricthtml'), '', 200, 'dolibarr_notes', 'In', false, false, false, ROWS_5, '90%');
            print $doleditor->Create(1);
        } else {
            print '<input class="flat'.(in_array($val['type'], array('date')) ? ' maxwidth100' : ' maxwidth200').'" type="text" name="'.$key.'" value="'.GETPOST($key, 'alpha').'">';
        }

        print '</td>';
        print '</tr>';
    }

    print '</table>';

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel("Create", $cancel, array(), 0, 'ReButton');

    print '</form>';
}

// Part to edit record
if (($id || $ref) && $action == 'edit') {
    print load_fiche_titre($langs->trans('Lot'));

    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head(array(), '');

    print '<table class="border centpercent tableforfieldedit">';

    foreach ($object->fields as $key => $val) {
        if ($val['noteditable']) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif', 'status', 'ref'))) continue;

        print '<tr>';
        print '<td'.(empty($val['css'])?'':' class="'.$val['css'].'"').'>';
        print $langs->trans($val['label']);
        if (!empty($val['help'])) print $form->textwithpicto('', $langs->trans($val['help']));
        if ($val['notnull'] > 0) print ' <span class="fieldrequired">*</span>';
        print '</td>';
        print '<td>';

        if ($val['type'] == 'integer:Product:product/class/product.class.php:1') {
            print $form->select_produits($object->$key, $key, '', 0, 0, 1, 2, '', 0, array(), 0, '1', 0, 'minwidth200', 0, '', null, 1);
        } elseif ($val['type'] == 'integer:Entrepot:product/stock/class/entrepot.class.php:1') {
            print $formproduct->selectWarehouses($object->$key, $key, '', 1, 0, 0, '', 0, 0, array(), 'minwidth200');
        } elseif ($val['type'] == 'integer:PharmaLocation:pharmacie_stock/class/pharmalocation.class.php:1') {
            print $form->selectForForms('PharmaLocation:pharmacie_stock/class/pharmalocation.class.php', $key, $object->$key, 1, '', '', 'minwidth200');
        } elseif ($val['type'] == 'date') {
            print $form->selectDate($object->$key, $key, 0, 0, 1, '', 1, 1);
        } elseif ($val['type'] == 'real') {
            print '<input class="flat" type="number" name="'.$key.'" value="'.$object->$key.'">';
        } elseif ($val['type'] == 'html') {
            include_once DOL_DOCUMENT_ROOT.'/core/class/doleditor.class.php';
            $doleditor = new DolEditor($key, $object->$key, '', 200, 'dolibarr_notes', 'In', false, false, false, ROWS_5, '90%');
            print $doleditor->Create(1);
        } else {
            print '<input class="flat'.(in_array($val['type'], array('date')) ? ' maxwidth100' : ' maxwidth200').'" type="text" name="'.$key.'" value="'.$object->$key.'">';
        }

        print '</td>';
        print '</tr>';
    }

    print '</table>';

    print dol_get_fiche_end();

    print $form->buttonsSaveCancel("Save", $cancel, array(), 0, 'ReButton');

    print '</form>';
}

// Part to show record
if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $res = $object->fetch_optionals();

    $head = array();
    $head[0][0] = dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?id='.$object->id;
    $head[0][1] = $langs->trans("Card");
    $head[0][2] = 'card';

    print dol_get_fiche_head($head, 'card', $langs->trans('PharmaLot'), -1, $object->picto);

    $formconfirm = '';

    // Confirmation to delete
    if ($action == 'delete') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteLot'), $langs->trans('ConfirmDeleteLot'), 'confirm_delete', '', 0, 1);
    }

    // Call Hook formConfirm
    $parameters = array('formConfirm' => $formconfirm, 'lineid' => $lineid);
    $reshook = $hookmanager->executeHooks('formConfirm', $parameters, $object, $action);
    if (empty($reshook)) $formconfirm .= $hookmanager->resPrint;
    elseif ($reshook > 0) $formconfirm = $hookmanager->resPrint;

    // Print form confirm
    print $formconfirm;

    // Object card
    // ------------------------------------------------------------
    $linkback = '<a href="'.dol_buildpath('/pharmacie_stock/lot_list.php', 1).'?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';

    $morehtmlref = '<div class="refidno">';
    $morehtmlref .= '</div>';

    dol_banner_tab($object, 'ref', $linkback, 1, 'ref', 'ref', $morehtmlref);

    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<div class="underbanner clearboth"></div>';
    print '<table class="border tableforfield" width="100%">';

    foreach ($object->fields as $key => $val) {
        if ($val['visible'] < 0) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;

        print '<tr>';
        print '<td'.(empty($val['css'])?'':' class="'.$val['css'].'"').'>';
        print $langs->trans($val['label']);
        print '</td>';
        print '<td>';

        if ($key == 'fk_product') {
            $producttmp = new Product($db);
            $producttmp->fetch($object->$key);
            print $producttmp->getNomUrl(1);
        } elseif ($key == 'fk_warehouse') {
            $warehousetmp = new Entrepot($db);
            $warehousetmp->fetch($object->$key);
            print $warehousetmp->getNomUrl(1);
        } elseif ($key == 'fk_location') {
            $locationtmp = new PharmaLocation($db);
            $locationtmp->fetch($object->$key);
            print $locationtmp->getNomUrl(1);
        } elseif ($key == 'status') {
            print $object->getLibStatut(5);
        } elseif ($key == 'date_peremption' || $key == 'date_fabrication') {
            print dol_print_date($object->$key, 'day');
            if ($key == 'date_peremption') {
                $date_peremption = $object->$key;
                $now = dol_now();
                $alert_days = !empty($conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS) ? $conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS : 30;
                if ($date_peremption < $now) {
                    print ' <span class="badge badge-danger">'.$langs->trans("Expired").'</span>';
                } elseif ($date_peremption < ($now + ($alert_days * 86400))) {
                    $days_left = round(($date_peremption - $now) / 86400);
                    print ' <span class="badge badge-warning">'.$langs->trans("ExpiresInXDays", $days_left).'</span>';
                } else {
                    $days_left = round(($date_peremption - $now) / 86400);
                    print ' <span class="badge badge-success">'.$langs->trans("ValidForXDays", $days_left).'</span>';
                }
            }
        } elseif ($key == 'quantity') {
            print price($object->$key, 0, '', 0, 0);
        } elseif ($key == 'commentaire') {
            print $object->$key;
        } else {
            print $object->$key;
        }

        print '</td>';
        print '</tr>';
    }

    print '</table>';
    print '</div>';

    print '</div>';
    print '<div style="clear:both"></div>';

    print dol_get_fiche_end();

    // Buttons for actions
    if ($action != 'presend' && $action != 'editline') {
        print '<div class="tabsAction">';
        if ($user->rights->pharmacie_stock->write) {
            print '<a class="butAction" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=edit&token='.newToken().'">'.$langs->trans("Modify").'</a>';
        }
        if ($user->rights->pharmacie_stock->delete) {
            print '<a class="butActionDelete" href="'.$_SERVER["PHP_SELF"].'?id='.$object->id.'&action=delete&token='.newToken().'">'.$langs->trans("Delete").'</a>';
        }
        print '</div>';
    }
}

// End of page
llxFooter();
$db->close();
