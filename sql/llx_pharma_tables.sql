-- Table for pharmacy locations (entrepôt/rayon/étagère/tiroir)
CREATE TABLE llx_pharma_location (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer DEFAULT 1 NOT NULL,
    ref varchar(128) NOT NULL,
    label varchar(255) NOT NULL,
    type varchar(50) NOT NULL, -- warehouse, rack, shelf, drawer
    fk_parent integer DEFAULT 0, -- parent location (0 if top level)
    description text,
    fk_user_creat integer DEFAULT NULL,
    fk_user_modif integer DEFAULT NULL,
    datec datetime DEFAULT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    status integer DEFAULT 1,
    import_key varchar(14) DEFAULT NULL
) ENGINE=innodb;

CREATE TABLE llx_pharma_location_extrafields (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    import_key varchar(14) DEFAULT NULL,
    fk_object integer NOT NULL
) ENGINE=innodb;

-- Table for medicine lots
CREATE TABLE llx_pharma_lot (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer DEFAULT 1 NOT NULL,
    ref varchar(128) NOT NULL,
    fk_product integer NOT NULL,
    num_lot varchar(128) NOT NULL,
    date_fabrication date DEFAULT NULL,
    date_peremption date NOT NULL,
    quantity decimal(10,2) DEFAULT 0,
    fk_warehouse integer DEFAULT NULL,
    fk_location integer DEFAULT NULL,
    status integer DEFAULT 1, -- 0=expired, 1=valid, 2=consumed, 3=destroyed
    commentaire text,
    fk_user_creat integer DEFAULT NULL,
    fk_user_modif integer DEFAULT NULL,
    datec datetime DEFAULT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    import_key varchar(14) DEFAULT NULL
) ENGINE=innodb;

CREATE TABLE llx_pharma_lot_extrafields (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    import_key varchar(14) DEFAULT NULL,
    fk_object integer NOT NULL
) ENGINE=innodb;

-- Table for stock movements with traceability
CREATE TABLE llx_pharma_stock_mouvement (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer DEFAULT 1 NOT NULL,
    datem datetime DEFAULT NULL,
    fk_product integer NOT NULL,
    fk_warehouse integer DEFAULT NULL,
    fk_location integer DEFAULT NULL,
    fk_lot integer DEFAULT NULL,
    type_mouvement varchar(50) NOT NULL, -- reception, vente, destruction, retour, transfert
    value decimal(10,2) DEFAULT 0, -- quantity (positive or negative)
    price decimal(10,2) DEFAULT 0,
    label varchar(255) DEFAULT NULL,
    fk_user_author integer DEFAULT NULL,
    fk_source integer DEFAULT NULL, -- source document id
    type_source varchar(50) DEFAULT NULL, -- commande, facture, expedition
    import_key varchar(14) DEFAULT NULL
) ENGINE=innodb;

-- Table for alerts
CREATE TABLE llx_pharma_alerte (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer DEFAULT 1 NOT NULL,
    fk_type integer NOT NULL DEFAULT 0, -- 1=expiration, 2=stock_bas, 3=peremption_proche
    fk_product integer DEFAULT NULL,
    fk_lot integer DEFAULT NULL,
    label varchar(255) NOT NULL,
    description text,
    date_alerte date NOT NULL,
    date_resolu date DEFAULT NULL,
    fk_user_resolu integer DEFAULT NULL,
    etat integer DEFAULT 0, -- 0=nouveau, 1=vu, 2=resolu, 3=ignore
    fk_user_creat integer DEFAULT NULL,
    datec datetime DEFAULT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;

-- Table for medicine data (CIP, DCI, etc.)
CREATE TABLE llx_pharma_medicament_reference (
    rowid integer AUTO_INCREMENT PRIMARY KEY,
    entity integer DEFAULT 1 NOT NULL,
    cip13 varchar(13) NOT NULL,
    cip7 varchar(7) DEFAULT NULL,
    dci varchar(255) NOT NULL,
    nom_commercial varchar(255) DEFAULT NULL,
    forme varchar(100) DEFAULT NULL,
    dosage varchar(100) DEFAULT NULL,
    presentation varchar(255) DEFAULT NULL,
    classe_atc varchar(10) DEFAULT NULL,
    classe_thérapeutique varchar(255) DEFAULT NULL,
    laboratoire varchar(255) DEFAULT NULL,
    liste varchar(10) DEFAULT NULL, -- I, II, III
    taux_remboursement varchar(20) DEFAULT NULL,
    code_fiscal integer DEFAULT 0, -- 0=exonère, 1=taux réduit 9%, 2=taux normal 18%
    active integer DEFAULT 1,
    datec datetime DEFAULT NULL,
    tms timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=innodb;

-- Create indexes
ALTER TABLE llx_pharma_location ADD UNIQUE INDEX uk_pharma_location_ref (ref, entity);
ALTER TABLE llx_pharma_lot ADD INDEX idx_pharma_lot_product (fk_product);
ALTER TABLE llx_pharma_lot ADD INDEX idx_pharma_lot_peremption (date_peremption);
ALTER TABLE llx_pharma_lot ADD INDEX idx_pharma_lot_status (status);
ALTER TABLE llx_pharma_stock_mouvement ADD INDEX idx_pharma_mouvement_product (fk_product);
ALTER TABLE llx_pharma_stock_mouvement ADD INDEX idx_pharma_mouvement_lot (fk_lot);
ALTER TABLE llx_pharma_stock_mouvement ADD INDEX idx_pharma_mouvement_date (datem);
ALTER TABLE llx_pharma_alerte ADD INDEX idx_pharma_alerte_state (etat);
ALTER TABLE llx_pharma_alerte ADD INDEX idx_pharma_alerte_date (date_alerte);
ALTER TABLE llx_pharma_medicament_reference ADD UNIQUE INDEX uk_pharma_med_cip (cip13);
ALTER TABLE llx_pharma_medicament_reference ADD INDEX idx_pharma_med_dci (dci);
