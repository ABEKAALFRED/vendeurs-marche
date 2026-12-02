-- Vendeurs au marché : base MySQL pour XAMPP
-- api.php exécute ce fichier tout seul si la base n'existe pas encore.
-- Vous pouvez aussi l'importer à la main dans phpMyAdmin (onglet Importer).

CREATE DATABASE IF NOT EXISTS marche_vendeurs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE marche_vendeurs;

CREATE TABLE IF NOT EXISTS config (
  id        VARCHAR(20)  NOT NULL PRIMARY KEY,
  nom       VARCHAR(120) NOT NULL,
  taux      DECIMAL(12,2) NOT NULL COMMENT 'FC pour 1 dollar',
  tarif     DECIMAL(12,2) NOT NULL COMMENT 'taxe journalière par défaut, en FC',
  ferme     TINYINT      NOT NULL DEFAULT 0 COMMENT 'jour de fermeture : 0 = dimanche, -1 = aucun'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS etals (
  id        VARCHAR(40)  NOT NULL PRIMARY KEY,
  code      VARCHAR(20)  NOT NULL UNIQUE,
  zone      VARCHAR(80)  NOT NULL,
  surface   DECIMAL(8,2) NOT NULL DEFAULT 0 COMMENT 'm²',
  tarif     DECIMAL(12,2) NOT NULL COMMENT 'taxe journalière en FC'
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vendeurs (
  id        VARCHAR(40)  NOT NULL PRIMARY KEY,
  nom       VARCHAR(120) NOT NULL,
  telephone VARCHAR(40)  NOT NULL DEFAULT '',
  carte     VARCHAR(40)  NOT NULL DEFAULT '' COMMENT 'numéro de carte vendeur',
  produit   VARCHAR(120) NOT NULL DEFAULT '',
  etal_id   VARCHAR(40)  NULL,
  debut     DATE         NOT NULL COMMENT 'taxé à partir de cette date',
  statut    ENUM('actif','suspendu') NOT NULL DEFAULT 'actif',
  exemple   TINYINT(1)   NOT NULL DEFAULT 0,
  INDEX (etal_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS paiements (
  id             VARCHAR(40)  NOT NULL PRIMARY KEY,
  vendeur_id     VARCHAR(40)  NOT NULL,
  date           DATE         NOT NULL,
  jours          DECIMAL(6,2) NOT NULL DEFAULT 1,
  devise         ENUM('FC','USD') NOT NULL DEFAULT 'FC',
  montant_devise DECIMAL(14,2) NOT NULL COMMENT 'montant dans la monnaie payée',
  taux           DECIMAL(12,2) NOT NULL COMMENT 'taux appliqué au paiement',
  montant        DECIMAL(14,2) NOT NULL COMMENT 'équivalent en FC',
  mode           VARCHAR(30)  NOT NULL DEFAULT 'Espèces',
  agent          VARCHAR(80)  NOT NULL DEFAULT '',
  recu           VARCHAR(30)  NOT NULL,
  ts             BIGINT       NOT NULL DEFAULT 0,
  INDEX (vendeur_id), INDEX (date)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS controles (
  id         VARCHAR(40)  NOT NULL PRIMARY KEY,
  vendeur_id VARCHAR(40)  NOT NULL,
  etal       VARCHAR(20)  NOT NULL DEFAULT '',
  date       VARCHAR(16)  NOT NULL COMMENT 'AAAA-MM-JJTHH:MM',
  resultat   VARCHAR(60)  NOT NULL,
  amende     DECIMAL(14,2) NOT NULL DEFAULT 0 COMMENT 'en FC',
  note       TEXT         NULL,
  agent      VARCHAR(80)  NOT NULL DEFAULT '',
  situation  VARCHAR(60)  NOT NULL DEFAULT '',
  INDEX (vendeur_id)
) ENGINE=InnoDB;

-- Données d'exemple (à modifier ou supprimer depuis l'application)
INSERT IGNORE INTO config VALUES ('marche','Marché central',2800,1000,0);

INSERT IGNORE INTO etals (id,code,zone,surface,tarif) VALUES
('a01','A-01','A · Vivres',6,1000),('a02','A-02','A · Vivres',6,1000),('a03','A-03','A · Vivres',6,1000),('a04','A-04','A · Vivres',6,1000),('a05','A-05','A · Vivres',4,1000),
('b01','B-01','B · Fruits et légumes',4,500),('b02','B-02','B · Fruits et légumes',4,500),('b03','B-03','B · Fruits et légumes',4,500),('b04','B-04','B · Fruits et légumes',4,500),('b05','B-05','B · Fruits et légumes',4,500),
('c01','C-01','C · Textile',9,2000),('c02','C-02','C · Textile',9,2000),('c03','C-03','C · Textile',9,2000),('c04','C-04','C · Textile',9,2000),
('d01','D-01','D · Poisson',5,1500),('d02','D-02','D · Poisson',5,1500),('d03','D-03','D · Poisson',5,1500);

INSERT IGNORE INTO vendeurs (id,nom,telephone,carte,produit,etal_id,debut,statut,exemple) VALUES
('v01','Aminata Diallo','70 55 01 12','MC-0141','Riz, mil','a01','2026-11-23','actif',1),
('v02','Moussa Traoré','70 55 02 34','MC-0142','Huile, sucre','a02','2026-11-23','actif',1),
('v03','Fatou Ndiaye','70 55 03 56','MC-0143','Céréales, haricots','a03','2026-11-23','actif',1),
('v04','Koffi Mensah','70 55 04 78','MC-0158','Épices','a05','2026-12-01','actif',1),
('v05','Awa Koné','70 55 05 90','MC-0144','Tomates, piments','b01','2026-11-23','actif',1),
('v06','Ibrahim Sow','70 55 06 21','MC-0145','Oignons, ail','b02','2026-11-23','actif',1),
('v07','Mariam Cissé','70 55 07 43','MC-0146','Fruits','b03','2026-11-23','actif',1),
('v08','Jean-Baptiste Kouassi','70 55 08 65','MC-0147','Manioc, igname','b05','2026-11-23','actif',1),
('v09','Aïcha Bamba','70 55 09 87','MC-0148','Pagnes, wax','c01','2026-11-23','actif',1),
('v10','Seydou Keita','70 55 10 19','MC-0149','Friperie','c02','2026-11-23','actif',1),
('v11','Rokia Sanogo','70 55 11 28','MC-0150','Chaussures','c04','2026-11-23','suspendu',1),
('v12','Ousmane Fofana','70 55 12 46','MC-0151','Poisson fumé','d01','2026-11-23','actif',1),
('v13','Adjoa Asante','70 55 13 64','MC-0152','Poisson frais','d02','2026-11-23','actif',1);

INSERT IGNORE INTO paiements (id,vendeur_id,date,jours,devise,montant_devise,taux,montant,mode,agent,recu,ts) VALUES
('p01','v01','2026-11-28',6,'FC',6000,2800,6000,'Espèces','K. Ouédraogo','R261128-A7K2',1795850000000),
('p02','v01','2026-12-02',3,'FC',3000,2800,3000,'Espèces','K. Ouédraogo','R261202-B3M9',1796205000000),
('p03','v02','2026-11-28',6,'FC',6000,2800,6000,'Mobile money','S. Diop','R261128-C1P4',1795851000000),
('p04','v02','2026-12-01',2,'FC',2000,2800,2000,'Espèces','S. Diop','R261201-D8Q1',1796120000000),
('p05','v03','2026-11-25',3,'FC',3000,2800,3000,'Espèces','K. Ouédraogo','R261125-E5T7',1795590000000),
('p06','v03','2026-11-27',1,'FC',1000,2800,1000,'Espèces','K. Ouédraogo','R261127-F2W3',1795760000000),
('p07','v04','2026-12-01',1,'FC',1000,2800,1000,'Espèces','S. Diop','R261201-G6X8',1796121000000),
('p08','v04','2026-12-02',1,'FC',1000,2800,1000,'Espèces','S. Diop','R261202-H4Y2',1796206000000),
('p09','v05','2026-11-28',6,'FC',3000,2800,3000,'Espèces','S. Diop','R261128-J9Z5',1795852000000),
('p10','v05','2026-12-01',2,'FC',1000,2800,1000,'Espèces','S. Diop','R261201-K3A6',1796122000000),
('p11','v05','2026-12-02',1,'FC',500,2800,500,'Espèces','K. Ouédraogo','R261202-L7B1',1796207000000),
('p12','v06','2026-11-28',6,'FC',3000,2800,3000,'Espèces','S. Diop','R261128-M2C8',1795853000000),
('p13','v07','2026-11-28',6,'FC',3000,2800,3000,'Mobile money','K. Ouédraogo','R261128-N5D3',1795854000000),
('p14','v07','2026-12-01',2,'FC',1000,2800,1000,'Espèces','K. Ouédraogo','R261201-P8E9',1796123000000),
('p15','v09','2026-11-23',2,'FC',4000,2800,4000,'Espèces','S. Diop','R261123-Q1F4',1795420000000),
('p16','v09','2026-12-02',7,'USD',5,2800,14000,'Espèces','S. Diop','R261202-R6G7',1796208000000),
('p17','v10','2026-11-28',7,'USD',5,2800,14000,'Espèces','S. Diop','R261128-S3H2',1795855000000),
('p18','v10','2026-12-01',1,'FC',2000,2800,2000,'Espèces','S. Diop','R261201-T9J5',1796124000000),
('p19','v12','2026-11-28',7,'FC',10500,2800,10500,'Espèces','K. Ouédraogo','R261128-U4K1',1795856000000),
('p20','v12','2026-12-02',2,'FC',3000,2800,3000,'Espèces','K. Ouédraogo','R261202-V7L6',1796209000000),
('p21','v13','2026-11-26',4,'FC',6000,2800,6000,'Espèces','S. Diop','R261126-W2M3',1795680000000),
('p22','v13','2026-11-28',3,'FC',4500,2800,4500,'Espèces','S. Diop','R261128-X5N8',1795857000000);

INSERT IGNORE INTO controles (id,vendeur_id,etal,date,resultat,amende,note,agent,situation) VALUES
('c01','v08','B-05','2026-12-02T09:40','Taxe non payée',5000,'Promet de régler samedi.','M. Kaboré','En retard · 8 jours'),
('c02','v05','B-01','2026-12-02T09:55','Conforme',0,'','M. Kaboré','À jour'),
('c03','v11','C-04','2026-11-30T10:20','Hygiène insuffisante',10000,'Étal suspendu jusqu’à remise en état.','M. Kaboré','À percevoir'),
('c04','v03','A-03','2026-12-01T11:05','Hors emplacement',2000,'Marchandise posée sur l’allée centrale.','M. Kaboré','En retard · 3 jours');
