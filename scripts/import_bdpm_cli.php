#!/usr/bin/env php
<?php
/**
 * Script CLI pour importer les médicaments BDPM
 */

require_once dirname(__DIR__) . '/test/phpunit/bootstrap.php';

// Utiliser les stubs du bootstrap
$db = new DoliDB();
$user = new User($db);

$directory = dirname(__DIR__) . '/../../../data/medicaments';

if (!is_dir($directory)) {
    echo "ERREUR: Le répertoire $directory n'existe pas.\n";
    echo "Veuillez d'abord télécharger les fichiers BDPM.\n";
    exit(1);
}

$files = [
    'CIS_bdpm.txt' => 'specialites',
    'CIS_CIP_bdpm.txt' => 'presentations',
    'CIS_COMPO_bdpm.txt' => 'compositions',
];

$imported = 0;
$skipped = 0;
$errors = [];

foreach ($files as $filename => $type) {
    $filepath = $directory . '/' . $filename;
    if (!file_exists($filepath)) {
        echo "Fichier non trouvé: $filepath - Ignoré\n";
        continue;
    }

    echo "Import du fichier $filename ($type)...\n";
    
    $handle = fopen($filepath, 'r');
    if (!$handle) {
        $errors[] = "Impossible d'ouvrir: $filepath";
        continue;
    }

    $count = 0;
    while (($line = fgets($handle)) !== false) {
        $line = trim($line);
        if (empty($line)) continue;

        // Conversion UTF-8
        if (!mb_check_encoding($line, 'UTF-8')) {
            $line = iconv('ISO-8859-1', 'UTF-8', $line);
        }

        $data = explode("\t", $line);

        if ($type == 'specialites') {
            // Structure: CIS, denomination, forme, voies, statut_auth, procedure, commercialisation, date, statut_bdpm, num_auth, titulaire, surveillance
            if (count($data) < 12) {
                $skipped++;
                continue;
            }

            $cis = trim($data[0]);
            $denomination = trim($data[1]);
            $forme = trim($data[2]);
            $laboratoire = trim($data[10]);
            $statut = trim($data[6]);

            // Pour le test, on affiche juste les 10 premiers
            if ($imported < 10) {
                echo "  - CIS: $cis - $denomination ($forme) - Lab: $laboratoire\n";
            }

            $imported++;
        }

        $count++;
        if ($count % 1000 == 0) {
            echo "  Progression: $count lignes lues...\n";
        }
    }

    fclose($handle);
    echo "  Fichier terminé: $count lignes traitées\n\n";
}

echo "\n========================================\n";
echo "RÉSULTAT DE L'IMPORT\n";
echo "========================================\n";
echo "Total importés: $imported\n";
echo "Ignorés: $skipped\n";
echo "Erreurs: " . count($errors) . "\n";

if (count($errors) > 0) {
    echo "\nErreurs:\n";
    foreach ($errors as $error) {
        echo "  - $error\n";
    }
}

echo "\nNote: Cet import est une démonstration.\n";
echo "Pour un import réel dans Dolibarr, exécutez ce script depuis l'interface Dolibarr.\n";
