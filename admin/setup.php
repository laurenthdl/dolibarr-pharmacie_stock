<?php
/* Copyright (C) 2026 - Inexis Consulting <contact@inexisconsulting.ci>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file       htdocs/custom/pharmacie_stock/admin/setup.php
 * \ingroup    pharmacie_stock
 * \brief      Setup page for PharmacieStock module
 */

// Load Dolibarr environment
$res=0;
if (! $res && ! empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) $res=@include($_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php");
$tmp=empty($_SERVER['SCRIPT_FILENAME'])?'':$_SERVER['SCRIPT_FILENAME'];$tmp2=realpath(__FILE__); $i=strlen($tmp)-1; $j=strlen($tmp2)-1;
while($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i]==$tmp2[$j]) { $i--; $j--; }
if (! $res && $i > 0 && file_exists(substr($tmp, 0, ($i+1))."/main.inc.php")) $res=@include(substr($tmp, 0, ($i+1))."/main.inc.php");
if (! $res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php")) $res=@include(dirname(substr($tmp, 0, ($i+1)))."/main.inc.php");
if (! $res && file_exists("../../main.inc.php")) $res=@include("../../main.inc.php");
if (! $res && file_exists("../../../main.inc.php")) $res=@include("../../../main.inc.php");
if (! $res) die("Include of main fails");

// Libraries
require_once DOL_DOCUMENT_ROOT."/core/lib/admin.lib.php";
require_once DOL_DOCUMENT_ROOT."/core/lib/files.lib.php";
require_once DOL_DOCUMENT_ROOT."/custom/pharmacie_stock/core/modules/modPharmacieStock.class.php";

// Translations
$langs->loadLangs(array("admin", "pharmacie_stock@pharmacie_stock", "other"));

// Access control
if (!$user->admin) {
    accessforbidden();
}

// Parameters
$action = GETPOST('action', 'alpha');
$backtopage = GETPOST('backtopage', 'alpha');

// Module descriptor
$module = new modPharmacieStock($db);

/*
 * Actions
 */

if ($action == 'update') {
    $error = 0;
    
    // Alert expiration days
    $alert_days = GETPOST('PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS', 'int');
    if ($alert_days > 0) {
        $res = dolibarr_set_const($db, 'PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS', $alert_days, 'chaine', 0, '', $conf->entity);
        if ($res < 0) $error++;
    }
    
    // Alert stock minimum
    $stock_min = GETPOST('PHARMACIE_STOCK_ALERT_STOCK_MIN', 'int');
    if ($stock_min >= 0) {
        $res = dolibarr_set_const($db, 'PHARMACIE_STOCK_ALERT_STOCK_MIN', $stock_min, 'chaine', 0, '', $conf->entity);
        if ($res < 0) $error++;
    }
    
    // Use location
    $use_location = GETPOST('PHARMACIE_STOCK_USE_LOCATION', 'int');
    $res = dolibarr_set_const($db, 'PHARMACIE_STOCK_USE_LOCATION', $use_location, 'chaine', 0, '', $conf->entity);
    if ($res < 0) $error++;
    
    if (!$error) {
        setEventMessages($langs->trans("SetupSaved"), null, 'mesgs');
        header("Location: ".$_SERVER["PHP_SELF"]);
        exit;
    } else {
        setEventMessages($langs->trans("Error"), null, 'errors');
    }
}

if ($action == 'import_medicaments') {
    // Execute import script
    $import_script = DOL_DOCUMENT_ROOT."/custom/pharmacie_stock/scripts/import_bdpm.php";
    if (file_exists($import_script)) {
        require_once $import_script;
        $importer = new ImportMedicamentsBDPM($db, $user);
        $directory = DOL_DOCUMENT_ROOT."/../../data/medicaments";
        $imported = $importer->importFromDirectory($directory);
        $stats = $importer->getStats();
        setEventMessages(
            $langs->trans("MedicamentsImported", $stats['imported']), 
            null, 
            'mesgs'
        );
    } else {
        setEventMessages($langs->trans("ImportScriptNotFound"), null, 'errors');
    }
}

/*
 * View
 */

$help_url = '';
llxHeader('', $langs->trans('PharmacieStockSetup'), $help_url);

// Subheader
$linkback = '<a href="'.DOL_URL_ROOT.'/admin/modules.php?restore_lastsearch_values=1">'.$langs->trans("BackToModuleList").'</a>';
print load_fiche_titre($langs->trans('PharmacieStockSetup'), $linkback, 'title_setup');

// Configuration header
$head = admin_prepare_head(null);
print dol_get_fiche_head($head, 'pharmacie_stock', $langs->trans('PharmacieStock'), -1, 'pharma@pharmacie_stock');

// Setup page goes here
print '<form method="POST" action="'.$_SERVER["PHP_SELF"].'">';
print '<input type="hidden" name="token" value="'.newToken().'">';
print '<input type="hidden" name="action" value="update">';

print '<table class="noborder centpercent">';
print '<tr class="liste_titre">';
print '<td>'.$langs->trans("Parameter").'</td>';
print '<td>'.$langs->trans("Value").'</td>';
print '<td>'.$langs->trans("Description").'</td>';
print '</tr>';

// Alert expiration days
print '<tr class="oddeven">';
print '<td>'.$langs->trans("AlertExpirationDays").'</td>';
print '<td>';
$alert_days = !empty($conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS) ? $conf->global->PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS : 30;
print '<input type="number" name="PHARMACIE_STOCK_ALERT_EXPIRATION_DAYS" value="'.$alert_days.'" min="1" max="365">';
print ' '.$langs->trans("days");
print '</td>';
print '<td>'.$langs->trans("AlertExpirationDaysDesc").'</td>';
print '</tr>';

// Alert stock minimum
print '<tr class="oddeven">';
print '<td>'.$langs->trans("AlertStockMin").'</td>';
print '<td>';
$stock_min = !empty($conf->global->PHARMACIE_STOCK_ALERT_STOCK_MIN) ? $conf->global->PHARMACIE_STOCK_ALERT_STOCK_MIN : 10;
print '<input type="number" name="PHARMACIE_STOCK_ALERT_STOCK_MIN" value="'.$stock_min.'" min="0">';
print '</td>';
print '<td>'.$langs->trans("AlertStockMinDesc").'</td>';
print '</tr>';

// Use location
print '<tr class="oddeven">';
print '<td>'.$langs->trans("UseLocation").'</td>';
print '<td>';
$use_location = !empty($conf->global->PHARMACIE_STOCK_USE_LOCATION) ? $conf->global->PHARMACIE_STOCK_USE_LOCATION : 1;
print $form->selectyesno('PHARMACIE_STOCK_USE_LOCATION', $use_location, 1);
print '</td>';
print '<td>'.$langs->trans("UseLocationDesc").'</td>';
print '</tr>';

print '</table>';

print '<br><div class="center">';
print '<input type="submit" class="button button-save" value="'.$langs->trans("Save").'">';
print '</div>';

print '</form>';

print '<br><br>';

// Import section
print '<div class="titre">'.$langs->trans("ImportMedicaments").'</div>';
print '<br>';
print $langs->trans("ImportMedicamentsDesc");
print '<br><br>';
print '<a class="button" href="'.$_SERVER["PHP_SELF"].'?action=import_medicaments&token='.newToken().'">'.$langs->trans("ImportBDPM").'</a>';
print '<br><br>';

print '<br><br>';
print '<div class="info">';
print $langs->trans("PharmacieStockInfo");
print '</div>';

// Page end
print dol_get_fiche_end();
llxFooter();
$db->close();
