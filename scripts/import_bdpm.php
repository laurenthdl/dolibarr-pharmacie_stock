<?php
/**
 * Script d'import des médicaments depuis la Base de Données Publique des Médicaments (BDPM)
 * Source: https://base-donnees-publique.medicaments.gouv.fr/
 * Licence: Ouverte Etalab
 */

require_once DOL_DOCUMENT_ROOT.'/custom/pharmacie_stock/class/pharmamedicament.class.php';

class ImportMedicamentsBDPM
{
    private $db;
    private $user;
    private $separator = "\t"; // Séparateur tabulation
    private $errors = [];
    private $imported = 0;
    private $skipped = 0;

    public function __construct($db, $user)
    {
        $this->db = $db;
        $this->user = $user;
    }

    /**
     * Importe les médicaments depuis les fichiers BDPM
     * 
     * @param string $directory Répertoire contenant les fichiers
     * @return int Nombre de médicaments importés
     */
    public function importFromDirectory($directory)
    {
        $files = [
            'CIS_bdpm.txt' => 'specialites',
            'CIS_CIP_bdpm.txt' => 'presentations',
            'CIS_COMPO_bdpm.txt' => 'compositions',
        ];

        foreach ($files as $filename => $type) {
            $filepath = $directory . '/' . $filename;
            if (file_exists($filepath)) {
                $this->importFile($filepath, $type);
            } else {
                $this->errors[] = "Fichier non trouvé: $filepath";
            }
        }

        return $this->imported;
    }

    /**
     * Importe un fichier spécifique
     * 
     * @param string $filepath Chemin du fichier
     * @param string $type Type de données
     * @return int Nombre de lignes importées
     */
    public function importFile($filepath, $type)
    {
        $handle = fopen($filepath, 'r');
        if (!$handle) {
            $this->errors[] = "Impossible d'ouvrir le fichier: $filepath";
            return 0;
        }

        $count = 0;
        while (($line = fgets($handle)) !== false) {
            $line = trim($line);
            if (empty($line)) continue;

            // Conversion UTF-8 si nécessaire
            if (!mb_check_encoding($line, 'UTF-8')) {
                $line = iconv('ISO-8859-1', 'UTF-8', $line);
            }

            $data = explode($this->separator, $line);

            switch ($type) {
                case 'specialites':
                    $this->importSpecialite($data);
                    break;
                case 'presentations':
                    $this->importPresentation($data);
                    break;
                case 'compositions':
                    $this->importComposition($data);
                    break;
            }

            $count++;
            if ($count % 1000 == 0) {
                echo "Progression: $count lignes traitées...\n";
            }
        }

        fclose($handle);
        return $count;
    }

    /**
     * Importe une spécialité (médicament)
     * 
     * @param array $data Données du fichier
     * @return bool
     */
    private function importSpecialite($data)
    {
        // Structure du fichier CIS_bdpm.txt:
        // 0: Code CIS
        // 1: Dénomination du médicament
        // 2: Forme pharmaceutique
        // 3: Voies d'administration
        // 4: Statut de l'autorisation
        // 5: Type de procédure
        // 6: Etat de commercialisation
        // 7: Date d'autorisation (JJ/MM/AAAA)
        // 8: Statut BDM
        // 9: Numéro de l'autorisation
        // 10: Titulaire
        // 11: Surveillance renforcée

        if (count($data) < 12) {
            $this->skipped++;
            return false;
        }

        $cis = trim($data[0]);
        $denomination = trim($data[1]);
        $forme = trim($data[2]);
        $voies = trim($data[3]);
        $statut = trim($data[6]); // Etat de commercialisation

        // Vérifier si le médicament existe déjà
        $sql = "SELECT rowid FROM ".MAIN_DB_PREFIX."pharma_medicament_reference WHERE cip13 = '".$this->db->escape($cis)."'";
        $resql = $this->db->query($sql);
        if ($resql && $this->db->num_rows($resql) > 0) {
            $this->skipped++;
            return false;
        }

        // Insérer le médicament
        $sql = "INSERT INTO ".MAIN_DB_PREFIX."pharma_medicament_reference 
                (entity, cip13, dci, nom_commercial, forme, classe_atc, classe_thérapeutique, 
                 laboratoire, liste, active, datec)
                VALUES (1, 
                        '".$this->db->escape($cis)."',
                        '".$this->db->escape($denomination)."',
                        '".$this->db->escape($denomination)."',
                        '".$this->db->escape($forme)."',
                        '',
                        '',
                        '',
                        '',
                        ".($statut == 'Commercialisée' ? 1 : 0).",
                        NOW())";

        if ($this->db->query($sql)) {
            $this->imported++;
            return true;
        } else {
            $this->errors[] = "Erreur insertion: " . $this->db->lasterror();
            return false;
        }
    }

    /**
     * Importe une présentation (code CIP)
     * 
     * @param array $data Données du fichier
     * @return bool
     */
    private function importPresentation($data)
    {
        // Structure du fichier CIS_CIP_bdpm.txt:
        // 0: Code CIS
        // 1: Code CIP7
        // 2: Libellé de la présentation
        // 3: Statut de la présentation
        // 4: Etat de commercialisation
        // 5: Date de commercialisation (JJ/MM/AAAA)
        // 6: Code CIP13
        // 7: Agrément aux collectivités
        // 8: Taux de remboursement
        // 9: Prix
        // 10: Prix avec honoraires
        // 11: Honoraires

        if (count($data) < 12) {
            return false;
        }

        $cis = trim($data[0]);
        $cip7 = trim($data[1]);
        $libelle = trim($data[2]);
        $cip13 = trim($data[6]);
        $taux = trim($data[8]);

        // Mettre à jour le médicament avec le CIP
        $sql = "UPDATE ".MAIN_DB_PREFIX."pharma_medicament_reference 
                SET cip7 = '".$this->db->escape($cip7)."',
                    cip13 = '".$this->db->escape($cip13)."',
                    presentation = '".$this->db->escape($libelle)."',
                    taux_remboursement = '".$this->db->escape($taux)."'
                WHERE cip13 = '".$this->db->escape($cis)."'";

        return $this->db->query($sql);
    }

    /**
     * Importe une composition (substances actives)
     * 
     * @param array $data Données du fichier
     * @return bool
     */
    private function importComposition($data)
    {
        // Structure du fichier CIS_COMPO_bdpm.txt:
        // 0: Code CIS
        // 1: Désignation de l'élément
        // 2: Code de la substance
        // 3: Dénomination de la substance
        // 4: Dosage
        // 5: Référence du dosage
        // 6: Nature du composant
        // 7: Numéro de liaison

        if (count($data) < 8) {
            return false;
        }

        $cis = trim($data[0]);
        $substance = trim($data[3]);
        $dosage = trim($data[4]);

        // Mettre à jour le DCI
        $sql = "UPDATE ".MAIN_DB_PREFIX."pharma_medicament_reference 
                SET dci = '".$this->db->escape($substance)."',
                    dosage = '".$this->db->escape($dosage)."'
                WHERE cip13 = '".$this->db->escape($cis)."'";

        return $this->db->query($sql);
    }

    /**
     * Retourne les erreurs
     * 
     * @return array
     */
    public function getErrors()
    {
        return $this->errors;
    }

    /**
     * Retourne les statistiques d'import
     * 
     * @return array
     */
    public function getStats()
    {
        return [
            'imported' => $this->imported,
            'skipped' => $this->skipped,
            'errors' => count($this->errors)
        ];
    }
}

// Exemple d'utilisation:
// $importer = new ImportMedicamentsBDPM($db, $user);
// $importer->importFromDirectory('/chemin/vers/fichiers');
// print_r($importer->getStats());
