-- DDL – Cabinet Médical
-- Projet SAÉ – L3 Informatique – Groupe C
-- Auteur : Meriem SIMYA
-- Date   : 15/10/2026
-- SGBD   : PostgreSQL 14+

-- PARTIE 1 : CREATION DES TABLES (DDL)

-- Suppression des tables (ordre inverse des dépendances)
DROP TABLE IF EXISTS PRESCRIRE;
DROP TABLE IF EXISTS REALISER;
DROP TABLE IF EXISTS ORDONNANCE;
DROP TABLE IF EXISTS FACTURE;
DROP TABLE IF EXISTS CONSULTATION;
DROP TABLE IF EXISTS RENDEZ_VOUS;
DROP TABLE IF EXISTS UTILISATEUR;
DROP TABLE IF EXISTS PRATICIEN;
DROP TABLE IF EXISTS PATIENT;
DROP TABLE IF EXISTS ACTE_MEDICAL;
DROP TABLE IF EXISTS MEDICAMENT;
DROP TABLE IF EXISTS SALLE;
DROP TABLE IF EXISTS SPECIALITE;
DROP TABLE IF EXISTS PERSONNE;

-- 1. Tables sans clé étrangère (entités indépendantes)

CREATE TABLE PERSONNE (
    id_personne     VARCHAR(10)     NOT NULL,
    nom             VARCHAR(50)     NOT NULL,
    prenom          VARCHAR(50)     NOT NULL,
    date_naissance  DATE            NOT NULL,
    email           VARCHAR(100)    NULL,
    telephone       VARCHAR(15)     NULL,
    CONSTRAINT pk_personne PRIMARY KEY (id_personne),
    CONSTRAINT ck_personne_date CHECK (date_naissance >= '1900-01-01'),
    CONSTRAINT ck_personne_email CHECK (email LIKE '%_@_%.__%')
);

CREATE TABLE SPECIALITE (
    id_specialite   VARCHAR(10)     NOT NULL,
    libelle         VARCHAR(50)     NOT NULL,
    CONSTRAINT pk_specialite PRIMARY KEY (id_specialite),
    CONSTRAINT uq_specialite_libelle UNIQUE (libelle)
);

CREATE TABLE SALLE (
    id_salle        VARCHAR(10)     NOT NULL,
    numero          INTEGER         NOT NULL,
    CONSTRAINT pk_salle PRIMARY KEY (id_salle),
    CONSTRAINT uq_salle_numero UNIQUE (numero),
    CONSTRAINT ck_salle_numero CHECK (numero >= 1 AND numero <= 50)
);

CREATE TABLE MEDICAMENT (
    id_medicament   VARCHAR(10)     NOT NULL,
    nom             VARCHAR(100)    NOT NULL,
    dosage          VARCHAR(20)     NULL,
    CONSTRAINT pk_medicament PRIMARY KEY (id_medicament)
);

CREATE TABLE ACTE_MEDICAL (
    id_acte         VARCHAR(10)     NOT NULL,
    libelle         VARCHAR(100)    NOT NULL,
    tarif           DECIMAL(6,2)    NOT NULL,
    CONSTRAINT pk_acte_medical PRIMARY KEY (id_acte),
    CONSTRAINT ck_acte_tarif CHECK (tarif >= 0)
);


-- 2. Tables héritées de PERSONNE (is_a)

-- Patient hérite de Personne : PK = FK vers PERSONNE
CREATE TABLE PATIENT (
    id_patient      VARCHAR(10)     NOT NULL,
    numero_secu     VARCHAR(15)     NULL     UNIQUE,
    CONSTRAINT pk_patient PRIMARY KEY (id_patient),
    CONSTRAINT fk_patient_personne FOREIGN KEY (id_patient)
        REFERENCES PERSONNE (id_personne)
);

-- Praticien hérite de Personne : PK = FK vers PERSONNE
CREATE TABLE PRATICIEN (
    id_praticien    VARCHAR(10)     NOT NULL,
    n_rpps          VARCHAR(11)     NOT NULL    UNIQUE,
    id_specialite   VARCHAR(10)     NULL,
    CONSTRAINT pk_praticien PRIMARY KEY (id_praticien),
    CONSTRAINT fk_praticien_personne FOREIGN KEY (id_praticien)
        REFERENCES PERSONNE (id_personne),
    CONSTRAINT fk_praticien_specialite FOREIGN KEY (id_specialite)
        REFERENCES SPECIALITE (id_specialite)
);


-- 3. Table UTILISATEUR (association Avoir_Compte avec PERSONNE)

CREATE TABLE UTILISATEUR (
    id_utilisateur  VARCHAR(10)     NOT NULL,
    login           VARCHAR(30)     NOT NULL    UNIQUE,
    mot_de_passe    VARCHAR(255)    NOT NULL,
    role            VARCHAR(20)     NOT NULL,
    id_personne     VARCHAR(10)     NOT NULL    UNIQUE,
    CONSTRAINT pk_utilisateur PRIMARY KEY (id_utilisateur),
    CONSTRAINT fk_utilisateur_personne FOREIGN KEY (id_personne)
        REFERENCES PERSONNE (id_personne),
    CONSTRAINT ck_utilisateur_role CHECK (
        role IN ('patient', 'secretariat', 'administrateur')
    )
);

-- 4. Table RENDEZ_VOUS

CREATE TABLE RENDEZ_VOUS (
    id_rdv          VARCHAR(12)     NOT NULL,
    date_heure      TIMESTAMP       NOT NULL,
    statut          VARCHAR(20)     NOT NULL,
    jeton_qrcode    VARCHAR(64)     NOT NULL    UNIQUE,
    id_patient      VARCHAR(10)     NOT NULL,
    id_praticien    VARCHAR(10)     NOT NULL,
    id_salle        VARCHAR(10)     NULL,
    CONSTRAINT pk_rendez_vous PRIMARY KEY (id_rdv),
    CONSTRAINT fk_rdv_patient FOREIGN KEY (id_patient)
        REFERENCES PATIENT (id_patient),
    CONSTRAINT fk_rdv_praticien FOREIGN KEY (id_praticien)
        REFERENCES PRATICIEN (id_praticien),
    CONSTRAINT fk_rdv_salle FOREIGN KEY (id_salle)
        REFERENCES SALLE (id_salle),
    CONSTRAINT ck_rdv_statut CHECK (
        statut IN ('confirme', 'arrive', 'annule', 'honore')
    )
);

-- 5. Table CONSULTATION (1-1 avec RENDEZ_VOUS via Donner_Lieu_à)

CREATE TABLE CONSULTATION (
    id_consultation VARCHAR(12)     NOT NULL,
    motif           VARCHAR(255)    NULL,
    date_consultation TIMESTAMP     NOT NULL,
    id_rdv          VARCHAR(12)     NOT NULL    UNIQUE,
    CONSTRAINT pk_consultation PRIMARY KEY (id_consultation),
    CONSTRAINT fk_consultation_rdv FOREIGN KEY (id_rdv)
        REFERENCES RENDEZ_VOUS (id_rdv)
);

-- 6. Table FACTURE (1-1 avec CONSULTATION via Facturer)

CREATE TABLE FACTURE (
    id_facture      VARCHAR(12)     NOT NULL,
    montant         DECIMAL(7,2)    NOT NULL,
    moyen_paiement  VARCHAR(20)     NULL,
    date_facture    DATE            NOT NULL,
    id_consultation VARCHAR(12)     NOT NULL    UNIQUE,
    CONSTRAINT pk_facture PRIMARY KEY (id_facture),
    CONSTRAINT fk_facture_consultation FOREIGN KEY (id_consultation)
        REFERENCES CONSULTATION (id_consultation),
    CONSTRAINT ck_facture_montant CHECK (montant >= 0),
    CONSTRAINT ck_facture_moyen CHECK (
        moyen_paiement IN ('CB', 'especes', 'cheque')
    )
);

-- 7. Table ORDONNANCE (N-1 avec CONSULTATION via Etablir)

CREATE TABLE ORDONNANCE (
    id_ordonnance   VARCHAR(12)     NOT NULL,
    date_emission   DATE            NOT NULL,
    id_consultation VARCHAR(12)     NOT NULL,
    CONSTRAINT pk_ordonnance PRIMARY KEY (id_ordonnance),
    CONSTRAINT fk_ordonnance_consultation FOREIGN KEY (id_consultation)
        REFERENCES CONSULTATION (id_consultation)
);

-- 8. Tables associatives (N-N)

-- REALISER : association N-N entre CONSULTATION et ACTE_MEDICAL
CREATE TABLE REALISER (
    id_consultation VARCHAR(12)     NOT NULL,
    id_acte         VARCHAR(10)     NOT NULL,
    CONSTRAINT pk_realiser PRIMARY KEY (id_consultation, id_acte),
    CONSTRAINT fk_realiser_consultation FOREIGN KEY (id_consultation)
        REFERENCES CONSULTATION (id_consultation),
    CONSTRAINT fk_realiser_acte FOREIGN KEY (id_acte)
        REFERENCES ACTE_MEDICAL (id_acte)
);

-- PRESCRIRE : association N-N entre ORDONNANCE et MEDICAMENT
CREATE TABLE PRESCRIRE (
    id_ordonnance   VARCHAR(12)     NOT NULL,
    id_medicament   VARCHAR(10)     NOT NULL,
    posologie       VARCHAR(100)    NOT NULL,
    quantite        INTEGER         NOT NULL,
    CONSTRAINT pk_prescrire PRIMARY KEY (id_ordonnance, id_medicament),
    CONSTRAINT fk_prescrire_ordonnance FOREIGN KEY (id_ordonnance)
        REFERENCES ORDONNANCE (id_ordonnance),
    CONSTRAINT fk_prescrire_medicament FOREIGN KEY (id_medicament)
        REFERENCES MEDICAMENT (id_medicament),
    CONSTRAINT ck_prescrire_quantite CHECK (quantite > 0)
);

-- PARTIE 2 : INSERTION DU JEU DE DONNEES (du test : DML)

-- 1. PERSONNE (10 personnes : 5 patients + 3 praticiens + 2 secrétaires)

INSERT INTO PERSONNE VALUES ('PER001', 'Dupont',    'Marie',     '1985-03-15', 'marie.dupont@mail.fr',    '0601020304');
INSERT INTO PERSONNE VALUES ('PER002', 'Martin',    'Lucas',     '1990-07-22', 'lucas.martin@mail.fr',    '0612131415');
INSERT INTO PERSONNE VALUES ('PER003', 'Bernard',   'Sophie',    '1978-11-30', 'sophie.bernard@mail.fr',  '0623242526');
INSERT INTO PERSONNE VALUES ('PER004', 'Petit',     'Thomas',    '2000-01-10', 'thomas.petit@mail.fr',    '0634353637');
INSERT INTO PERSONNE VALUES ('PER005', 'Leroy',     'Camille',   '1995-06-18', 'camille.leroy@mail.fr',   '0645464748');
INSERT INTO PERSONNE VALUES ('PER006', 'Moreau',    'Jean',      '1970-09-05', 'jean.moreau@mail.fr',     '0656576869');
INSERT INTO PERSONNE VALUES ('PER007', 'Rousseau',  'Claire',    '1982-04-12', 'claire.rousseau@mail.fr', '0667687980');
INSERT INTO PERSONNE VALUES ('PER008', 'Faure',     'Antoine',   '1975-08-25', 'antoine.faure@mail.fr',   '0678798081');
INSERT INTO PERSONNE VALUES ('PER009', 'Girard',    'Nathalie',  '1988-12-03', 'nathalie.girard@mail.fr', '0689900112');
INSERT INTO PERSONNE VALUES ('PER010', 'Lemoine',   'Pierre',    '1992-02-28', 'pierre.lemoine@mail.fr',  '0690011223');

-- 2. SPECIALITE (4 spécialités)

INSERT INTO SPECIALITE VALUES ('SPE001', 'Médecine générale');
INSERT INTO SPECIALITE VALUES ('SPE002', 'Dermatologie');
INSERT INTO SPECIALITE VALUES ('SPE003', 'Cardiologie');
INSERT INTO SPECIALITE VALUES ('SPE004', 'Pédiatrie');

-- 3. SALLE (5 salles)

INSERT INTO SALLE VALUES ('SAL001', 1);
INSERT INTO SALLE VALUES ('SAL002', 2);
INSERT INTO SALLE VALUES ('SAL003', 3);
INSERT INTO SALLE VALUES ('SAL004', 4);
INSERT INTO SALLE VALUES ('SAL005', 5);

-- 4. MEDICAMENT (8 médicaments)

INSERT INTO MEDICAMENT VALUES ('MED001', 'Doliprane',       '1000mg');
INSERT INTO MEDICAMENT VALUES ('MED002', 'Amoxicilline',    '500mg');
INSERT INTO MEDICAMENT VALUES ('MED003', 'Ibuprofène',      '400mg');
INSERT INTO MEDICAMENT VALUES ('MED004', 'Oméprazole',      '20mg');
INSERT INTO MEDICAMENT VALUES ('MED005', 'Metformine',      '850mg');
INSERT INTO MEDICAMENT VALUES ('MED006', 'Ventoline',       '100µg');
INSERT INTO MEDICAMENT VALUES ('MED007', 'Lévothyrox',      '75µg');
INSERT INTO MEDICAMENT VALUES ('MED008', 'Bisoprolol',      '5mg');

-- 5. ACTE_MEDICAL (6 actes)

INSERT INTO ACTE_MEDICAL VALUES ('ACT001', 'Consultation générale',     25.00);
INSERT INTO ACTE_MEDICAL VALUES ('ACT002', 'Consultation spécialiste',  50.00);
INSERT INTO ACTE_MEDICAL VALUES ('ACT003', 'Électrocardiogramme',       75.50);
INSERT INTO ACTE_MEDICAL VALUES ('ACT004', 'Examen dermatologique',     46.00);
INSERT INTO ACTE_MEDICAL VALUES ('ACT005', 'Vaccination',               30.00);
INSERT INTO ACTE_MEDICAL VALUES ('ACT006', 'Bilan sanguin',             18.00);

-- 6. PATIENT (5 patients héritent de PERSONNE)

INSERT INTO PATIENT VALUES ('PER001', '185031512345678');
INSERT INTO PATIENT VALUES ('PER002', '190071234567890');
INSERT INTO PATIENT VALUES ('PER003', '278111098765432');
INSERT INTO PATIENT VALUES ('PER004', '200011234512345');
INSERT INTO PATIENT VALUES ('PER005', '295061876543210');

-- 7. PRATICIEN (3 praticiens héritent de PERSONNE)

INSERT INTO PRATICIEN VALUES ('PER006', '10000123456', 'SPE001');
INSERT INTO PRATICIEN VALUES ('PER007', '10000234567', 'SPE002');
INSERT INTO PRATICIEN VALUES ('PER008', '10000345678', 'SPE003');

-- 8. UTILISATEUR (8 comptes : 5 patients + 1 secrétaire + 1 admin + 1 praticien)

INSERT INTO UTILISATEUR VALUES ('UTI001', 'mdupont',     'hashed_pwd_001', 'patient',        'PER001');
INSERT INTO UTILISATEUR VALUES ('UTI002', 'lmartin',     'hashed_pwd_002', 'patient',        'PER002');
INSERT INTO UTILISATEUR VALUES ('UTI003', 'sbernard',    'hashed_pwd_003', 'patient',        'PER003');
INSERT INTO UTILISATEUR VALUES ('UTI004', 'tpetit',      'hashed_pwd_004', 'patient',        'PER004');
INSERT INTO UTILISATEUR VALUES ('UTI005', 'cleroy',      'hashed_pwd_005', 'patient',        'PER005');
INSERT INTO UTILISATEUR VALUES ('UTI006', 'ngirard',     'hashed_pwd_006', 'secretariat',    'PER009');
INSERT INTO UTILISATEUR VALUES ('UTI007', 'plemoine',    'hashed_pwd_007', 'administrateur', 'PER010');
INSERT INTO UTILISATEUR VALUES ('UTI008', 'jmoreau',     'hashed_pwd_008', 'patient',        'PER006');

-- 9. RENDEZ_VOUS (8 rendez-vous)

INSERT INTO RENDEZ_VOUS VALUES ('RDV001', '2026-10-20 09:00:00', 'confirme', 'QR_TOKEN_ABC001', 'PER001', 'PER006', 'SAL001');
INSERT INTO RENDEZ_VOUS VALUES ('RDV002', '2026-10-20 10:30:00', 'confirme', 'QR_TOKEN_ABC002', 'PER002', 'PER007', 'SAL002');
INSERT INTO RENDEZ_VOUS VALUES ('RDV003', '2026-10-20 14:00:00', 'arrive',   'QR_TOKEN_ABC003', 'PER003', 'PER006', 'SAL001');
INSERT INTO RENDEZ_VOUS VALUES ('RDV004', '2026-10-21 08:30:00', 'annule',   'QR_TOKEN_ABC004', 'PER004', 'PER008', 'SAL003');
INSERT INTO RENDEZ_VOUS VALUES ('RDV005', '2026-10-21 11:00:00', 'honore',   'QR_TOKEN_ABC005', 'PER005', 'PER007', 'SAL002');
INSERT INTO RENDEZ_VOUS VALUES ('RDV006', '2026-10-22 09:30:00', 'confirme', 'QR_TOKEN_ABC006', 'PER001', 'PER008', 'SAL003');
INSERT INTO RENDEZ_VOUS VALUES ('RDV007', '2026-10-22 15:00:00', 'confirme', 'QR_TOKEN_ABC007', 'PER003', 'PER007', 'SAL004');
INSERT INTO RENDEZ_VOUS VALUES ('RDV008', '2026-10-23 10:00:00', 'arrive',   'QR_TOKEN_ABC008', 'PER002', 'PER006', 'SAL005');

-- 10. CONSULTATION (6 consultations – pas pour RDV annulé ni en attente)

INSERT INTO CONSULTATION VALUES ('CON001', 'Douleurs thoraciques',    '2026-10-20 09:15:00', 'RDV001');
INSERT INTO CONSULTATION VALUES ('CON002', 'Examen cutané annuel',    '2026-10-20 10:45:00', 'RDV002');
INSERT INTO CONSULTATION VALUES ('CON003', 'Suivi tension',           '2026-10-20 14:15:00', 'RDV003');
INSERT INTO CONSULTATION VALUES ('CON004', 'Bilan de routine',        '2026-10-21 11:15:00', 'RDV005');
INSERT INTO CONSULTATION VALUES ('CON005', 'Contrôle cardiaque',      '2026-10-22 09:45:00', 'RDV006');
INSERT INTO CONSULTATION VALUES ('CON006', 'Acné persistante',        '2026-10-22 15:15:00', 'RDV007');

-- 11. FACTURE (5 factures)

INSERT INTO FACTURE VALUES ('FAC001',  25.00, 'CB',      '2026-10-20', 'CON001');
INSERT INTO FACTURE VALUES ('FAC002',  50.00, 'cheque',  '2026-10-20', 'CON002');
INSERT INTO FACTURE VALUES ('FAC003',  25.00, 'especes', '2026-10-20', 'CON003');
INSERT INTO FACTURE VALUES ('FAC004',  50.00, 'CB',      '2026-10-21', 'CON004');
INSERT INTO FACTURE VALUES ('FAC005',  75.50, 'CB',      '2026-10-22', 'CON005');

-- 12. ORDONNANCE (4 ordonnances)

INSERT INTO ORDONNANCE VALUES ('ORD001', '2026-10-20', 'CON001');
INSERT INTO ORDONNANCE VALUES ('ORD002', '2026-10-20', 'CON002');
INSERT INTO ORDONNANCE VALUES ('ORD003', '2026-10-20', 'CON003');
INSERT INTO ORDONNANCE VALUES ('ORD004', '2026-10-21', 'CON004');

-- 13. REALISER (7 actes réalisés pendant les consultations)

INSERT INTO REALISER VALUES ('CON001', 'ACT001');
INSERT INTO REALISER VALUES ('CON001', 'ACT003');
INSERT INTO REALISER VALUES ('CON002', 'ACT004');
INSERT INTO REALISER VALUES ('CON003', 'ACT001');
INSERT INTO REALISER VALUES ('CON004', 'ACT002');
INSERT INTO REALISER VALUES ('CON004', 'ACT005');
INSERT INTO REALISER VALUES ('CON005', 'ACT003');

-- 14. PRESCRIRE (8 prescriptions)

INSERT INTO PRESCRIRE VALUES ('ORD001', 'MED001', '1 comprimé matin et soir',          2);
INSERT INTO PRESCRIRE VALUES ('ORD001', 'MED008', '1 comprimé le matin',               1);
INSERT INTO PRESCRIRE VALUES ('ORD002', 'MED003', '1 comprimé si douleur (max 3/jour)', 1);
INSERT INTO PRESCRIRE VALUES ('ORD003', 'MED001', '1 comprimé matin midi et soir',     3);
INSERT INTO PRESCRIRE VALUES ('ORD003', 'MED004', '1 gélule avant le repas du soir',   1);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED002', '1 gélule matin midi et soir',       3);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED005', '1 comprimé matin et soir',          2);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED006', '2 bouffées si besoin',              1);
