<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/index.php
 * \ingroup    pharmacie_stock
 * \brief      Home page for PharmacieStock module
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

require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalot.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmalocation.class.php';
require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmamedicament.class.php';

$langs->loadLangs(array("pharmacie_stock@pharmacie_stock", "other"));

if (!$user->rights->pharmacie_stock->read) {
    accessforbidden();
}

// Statistics
$lot = new PharmaLot($db);
$sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."pharma_lot WHERE entity = ".$conf->entity;
$resql = $db->query($sql);
$nb_lots = 0;
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nb_lots = $obj->nb;
}

$sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."pharma_lot WHERE status = 0 AND entity = ".$conf->entity;
$resql = $db->query($sql);
$nb_expired = 0;
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nb_expired = $obj->nb;
}

$alert_days = !empty($conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS) ? $conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS : 30;
$sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."pharma_lot WHERE status = 1 AND date_peremption <= DATE_ADD(NOW(), INTERVAL ".$alert_days." DAY) AND entity = ".$conf->entity;
$resql = $db->query($sql);
$nb_alert = 0;
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nb_alert = $obj->nb;
}

$location = new PharmaLocation($db);
$sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."pharma_location WHERE entity = ".$conf->entity;
$resql = $db->query($sql);
$nb_locations = 0;
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nb_locations = $obj->nb;
}

$medicament = new PharmaMedicament($db);
$sql = "SELECT COUNT(*) as nb FROM ".MAIN_DB_PREFIX."pharma_medicament_reference WHERE entity = ".$conf->entity;
$resql = $db->query($sql);
$nb_medicaments = 0;
if ($resql) {
    $obj = $db->fetch_object($resql);
    $nb_medicaments = $obj->nb;
}

llxHeader('', $langs->trans('Pharmacie'), '');

print load_fiche_titre($langs->trans('PharmacieArea'), '', 'pharma@pharmacie_stock');

print '<div class="fichecenter">';

// Dashboard boxes
print '<div class="fichethirdleft">';

// Box: Lots
print '<div class="box">';
print '<table summary="'.dol_escape_htmltag($langs->trans("BoxTitleLots")).'" class="noborder boxtable">';
print '<tr class="liste_titre">';
print '<th class="liste_titre">'.$langs->trans("BoxTitleLots").'</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td class="nowrap">';
print '<a href="'.dol_buildpath('/pharmacie_stock/lot_list.php', 1).'">';
print img_picto('', 'lot@pharmacie_stock').' '.$langs->trans("TotalLots").': <strong>'.$nb_lots.'</strong>';
print '</a>';
print '</td>';
print '</tr>';
if ($nb_expired > 0) {
    print '<tr class="oddeven">';
    print '<td class="nowrap">';
    print '<a href="'.dol_buildpath('/pharmacie_stock/lot_list.php', 1).'?search_status=0">';
    print img_picto('', 'warning').' <span class="badge badge-danger">'.$langs->trans("ExpiredLots").': '.$nb_expired.'</span>';
    print '</a>';
    print '</td>';
    print '</tr>';
}
if ($nb_alert > 0) {
    print '<tr class="oddeven">';
    print '<td class="nowrap">';
    print '<a href="'.dol_buildpath('/pharmacie_stock/lot_list.php', 1).'?search_status=1">';
    print img_picto('', 'info').' <span class="badge badge-warning">'.$langs->trans("AlertLots").': '.$nb_alert.'</span>';
    print '</a>';
    print '</td>';
    print '</tr>';
}
print '</table>';
print '</div>';

print '</div>';

print '<div class="fichetwothirdright">';

// Box: Locations
print '<div class="box">';
print '<table summary="'.dol_escape_htmltag($langs->trans("BoxTitleLocations")).'" class="noborder boxtable">';
print '<tr class="liste_titre">';
print '<th class="liste_titre">'.$langs->trans("BoxTitleLocations").'</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td class="nowrap">';
print '<a href="'.dol_buildpath('/pharmacie_stock/location_list.php', 1).'">';
print img_picto('', 'stock@pharmacie_stock').' '.$langs->trans("TotalLocations").': <strong>'.$nb_locations.'</strong>';
print '</a>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

// Box: Medicaments
print '<div class="box">';
print '<table summary="'.dol_escape_htmltag($langs->trans("BoxTitleMedicaments")).'" class="noborder boxtable">';
print '<tr class="liste_titre">';
print '<th class="liste_titre">'.$langs->trans("BoxTitleMedicaments").'</th>';
print '</tr>';
print '<tr class="oddeven">';
print '<td class="nowrap">';
print '<a href="'.dol_buildpath('/pharmacie_stock/medicament_list.php', 1).'">';
print img_picto('', 'product@pharmacie_stock').' '.$langs->trans("TotalMedicaments").': <strong>'.$nb_medicaments.'</strong>';
print '</a>';
print '</td>';
print '</tr>';
print '</table>';
print '</div>';

print '</div>';

print '</div>';

// Quick actions
print '<div class="fichecenter"><br>';
print '<div class="fichethirdleft">';
print '<div class="info">';
print '<b>'.$langs->trans("QuickActions").'</b><br><br>';
print '<a class="button" href="'.dol_buildpath('/pharmacie_stock/lot_card.php', 1).'?action=create">'.img_picto('', 'add').' '.$langs->trans("NewLot").'</a><br><br>';
print '<a class="button" href="'.dol_buildpath('/pharmacie_stock/location_card.php', 1).'?action=create">'.img_picto('', 'add').' '.$langs->trans("NewLocation").'</a><br><br>';
print '<a class="button" href="'.dol_buildpath('/pharmacie_stock/medicament_card.php', 1).'?action=create">'.img_picto('', 'add').' '.$langs->trans("NewMedicament").'</a>';
print '</div>';
print '</div>';
print '</div>';

llxFooter();
$db->close();
