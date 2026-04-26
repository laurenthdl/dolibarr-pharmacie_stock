<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/medicament_card.php
 * \ingroup    pharmacie_stock
 * \brief      Card page for medicament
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

$id = GETPOST('id', 'int');
$ref = GETPOST('ref', 'alpha');
$action = GETPOST('action', 'aZ09');
$confirm = GETPOST('confirm', 'alpha');
$cancel = GETPOST('cancel', 'aZ09');
$backtopage = GETPOST('backtopage', 'alpha');

$object = new PharmaMedicament($db);

if ($id > 0 || !empty($ref)) {
    $ret = $object->fetch($id, $ref);
    if ($ret > 0) $id = $object->id;
}

if (!$user->rights->pharmacie_stock->read) {
    accessforbidden();
}

if (empty($reshook)) {
    $error = 0;
    $backurlforlist = dol_buildpath('/pharmacie_stock/medicament_list.php', 1);

    if (empty($backtopage) || ($cancel && empty($id))) {
        if (empty($backtopage) || ($cancel && strpos($backtopage, '__ID__'))) {
            if (empty($id) && (($action != 'add' && $action != 'create') || $cancel)) $backtopage = $backurlforlist;
            else $backtopage = dol_buildpath('/pharmacie_stock/medicament_card.php', 1).'?id='.($id > 0 ? $id : '__ID__');
        }
    }

    if ($cancel) {
        if (!empty($backtopage)) {
            header("Location: ".$backtopage);
            exit;
        }
        $action = '';
    }

    if ($action == 'add' && !$cancel) {
        foreach ($object->fields as $key => $val) {
            if ($val['noteditable']) continue;
            if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;
            $object->$key = GETPOST($key, 'alpha');
        }

        if (empty($object->cip13) || empty($object->dci)) {
            $error++;
            setEventMessages($langs->trans("ErrorFieldRequired", $langs->transnoentitiesnoconv("CIP13")." / ".$langs->transnoentitiesnoconv("DCI")), null, 'errors');
        }

        if (!$error) {
            $result = $object->create($user);
            if ($result > 0) {
                $id = $result;
                if (!empty($backtopage)) {
                    $backtopage = preg_replace('/__ID__/', $object->id, $backtopage);
                    header("Location: ".$backtopage);
                    exit;
                }
            } else {
                setEventMessages($object->error, null, 'errors');
                $action = 'create';
            }
        } else {
            $action = 'create';
        }
    }

    if ($action == 'update' && !$cancel) {
        foreach ($object->fields as $key => $val) {
            if ($val['noteditable']) continue;
            if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;
            $object->$key = GETPOST($key, 'alpha');
        }

        if (!$error) {
            $result = $object->update($user);
            if ($result > 0) {
                $action = 'view';
            } else {
                setEventMessages($object->error, null, 'errors');
                $action = 'edit';
            }
        } else {
            $action = 'edit';
        }
    }

    if ($action == 'confirm_delete') {
        $result = $object->delete($user);
        if ($result > 0) {
            header("Location: ".$backurlforlist);
            exit;
        } else {
            setEventMessages($object->error, null, 'errors');
        }
    }
}

$title = $langs->trans("PharmaMedicament");
llxHeader('', $title);

if ($action == 'create') {
    print load_fiche_titre($langs->trans('NewMedicament'), '', 'product@pharmacie_stock');
    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="add">';
    if ($backtopage) print '<input type="hidden" name="backtopage" value="'.$backtopage.'">';

    print dol_get_fiche_head(array(), '');
    print '<table class="border centpercent tableforfieldcreate">';

    foreach ($object->fields as $key => $val) {
        if ($val['noteditable']) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif', 'active'))) continue;

        print '<tr>';
        print '<td>'.$langs->trans($val['label']);
        if ($val['notnull'] > 0) print ' <span class="fieldrequired">*</span>';
        print '</td>';
        print '<td>';
        if ($key == 'code_fiscal') {
            print $form->selectarray($key, $val['arrayofkeyval'], GETPOST($key), 0, 0, 0, '', 0, 0, 0, '', 'minwidth200');
        } elseif ($key == 'liste') {
            print $form->selectarray($key, $val['arrayofkeyval'], GETPOST($key), 1, 0, 0, '', 0, 0, 0, '', 'minwidth200');
        } else {
            print '<input class="flat maxwidth200" type="text" name="'.$key.'" value="'.GETPOST($key).'">';
        }
        print '</td>';
        print '</tr>';
    }

    print '</table>';
    print dol_get_fiche_end();
    print $form->buttonsSaveCancel("Create", $cancel, array(), 0, 'ReButton');
    print '</form>';
}

if (($id || $ref) && $action == 'edit') {
    print load_fiche_titre($langs->trans('Medicament'));
    print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
    print '<input type="hidden" name="token" value="'.newToken().'">';
    print '<input type="hidden" name="action" value="update">';
    print '<input type="hidden" name="id" value="'.$object->id.'">';

    print dol_get_fiche_head(array(), '');
    print '<table class="border centpercent tableforfieldedit">';

    foreach ($object->fields as $key => $val) {
        if ($val['noteditable']) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif', 'active', 'cip13'))) continue;

        print '<tr>';
        print '<td>'.$langs->trans($val['label']);
        if ($val['notnull'] > 0) print ' <span class="fieldrequired">*</span>';
        print '</td>';
        print '<td>';
        if ($key == 'code_fiscal') {
            print $form->selectarray($key, $val['arrayofkeyval'], $object->$key, 0, 0, 0, '', 0, 0, 0, '', 'minwidth200');
        } elseif ($key == 'liste') {
            print $form->selectarray($key, $val['arrayofkeyval'], $object->$key, 1, 0, 0, '', 0, 0, 0, '', 'minwidth200');
        } else {
            print '<input class="flat maxwidth200" type="text" name="'.$key.'" value="'.$object->$key.'">';
        }
        print '</td>';
        print '</tr>';
    }

    print '</table>';
    print dol_get_fiche_end();
    print $form->buttonsSaveCancel("Save", $cancel, array(), 0, 'ReButton');
    print '</form>';
}

if ($object->id > 0 && (empty($action) || ($action != 'edit' && $action != 'create'))) {
    $head = array();
    $head[0][0] = dol_buildpath('/pharmacie_stock/medicament_card.php', 1).'?id='.$object->id;
    $head[0][1] = $langs->trans("Card");
    $head[0][2] = 'card';

    print dol_get_fiche_head($head, 'card', $langs->trans('PharmaMedicament'), -1, $object->picto);

    $formconfirm = '';
    if ($action == 'delete') {
        $formconfirm = $form->formconfirm($_SERVER["PHP_SELF"].'?id='.$object->id, $langs->trans('DeleteMedicament'), $langs->trans('ConfirmDeleteMedicament'), 'confirm_delete', '', 0, 1);
    }
    print $formconfirm;

    $linkback = '<a href="'.dol_buildpath('/pharmacie_stock/medicament_list.php', 1).'?restore_lastsearch_values=1">'.$langs->trans("BackToList").'</a>';
    dol_banner_tab($object, 'cip13', $linkback, 1, 'cip13', 'dci');

    print '<div class="fichecenter">';
    print '<div class="fichehalfleft">';
    print '<div class="underbanner clearboth"></div>';
    print '<table class="border tableforfield" width="100%">';

    foreach ($object->fields as $key => $val) {
        if ($val['visible'] < 0) continue;
        if (in_array($key, array('rowid', 'entity', 'date_creation', 'tms', 'fk_user_creat', 'fk_user_modif'))) continue;

        print '<tr>';
        print '<td>'.$langs->trans($val['label']).'</td>';
        print '<td>';
        if ($key == 'active') {
            print $object->active ? $langs->trans("Yes") : $langs->trans("No");
        } elseif ($key == 'code_fiscal') {
            print $object->fields['code_fiscal']['arrayofkeyval'][$object->code_fiscal] ?? '';
        } elseif ($key == 'liste') {
            print $object->fields['liste']['arrayofkeyval'][$object->liste] ?? '';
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

llxFooter();
$db->close();
