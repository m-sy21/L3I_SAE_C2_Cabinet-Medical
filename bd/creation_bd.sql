-- =====================================================================
--  SAÉ Cabinet médical - création de la base (DDL) et jeu de données (DML)
--  PostgreSQL
-- =====================================================================

-- 0. Types énumérés

CREATE TYPE statut_rdv AS ENUM ('confirme', 'arrive', 'annule', 'honore');
CREATE TYPE moyen_paiement_type AS ENUM ('CB', 'especes', 'cheque');

-- 1. Tables sans clé étrangère (entités indépendantes)

CREATE TABLE PERSONNE (
    id_personne     VARCHAR(10)     NOT NULL,
    nom             VARCHAR(50)     NOT NULL,
    prenom          VARCHAR(50)     NOT NULL,
    date_naissance  DATE            NOT NULL,
    email           VARCHAR(100)    NULL,
    telephone       VARCHAR(15)     NULL,
    login           VARCHAR(100)    NULL        UNIQUE,
    mot_de_passe    VARCHAR(255)    NULL,
    role            VARCHAR(20)     NULL,
    CONSTRAINT pk_personne PRIMARY KEY (id_personne),
    CONSTRAINT ck_personne_date CHECK (date_naissance >= '1900-01-01'),
    CONSTRAINT ck_personne_email CHECK (email LIKE '%_@_%.__%'),
    CONSTRAINT ck_personne_role CHECK (
        role IN ('patient', 'praticien', 'receptionniste', 'administrateur')
    ),
    -- une personne a un compte (login + mot de passe + rôle) ou n'en a pas
    CONSTRAINT ck_personne_compte CHECK (
        (login IS NULL AND mot_de_passe IS NULL AND role IS NULL)
        OR (login IS NOT NULL AND mot_de_passe IS NOT NULL AND role IS NOT NULL)
    )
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

-- Réceptionniste hérite de Personne : PK = FK vers PERSONNE
CREATE TABLE RECEPTIONNISTE (
    id_receptionniste VARCHAR(10)   NOT NULL,
    poste_accueil   VARCHAR(20)     NOT NULL,
    CONSTRAINT pk_receptionniste PRIMARY KEY (id_receptionniste),
    CONSTRAINT fk_receptionniste_personne FOREIGN KEY (id_receptionniste)
        REFERENCES PERSONNE (id_personne)
);


-- 3. Table RENDEZ_VOUS

CREATE TABLE RENDEZ_VOUS (
    id_rdv          VARCHAR(12)     NOT NULL,
    date_heure      TIMESTAMP       NOT NULL,
    statut          statut_rdv      NOT NULL,
    jeton_qrcode    VARCHAR(64)     NOT NULL    UNIQUE,
    id_patient      VARCHAR(10)     NOT NULL,
    id_praticien    VARCHAR(10)     NOT NULL,
    id_salle        VARCHAR(10)     NULL,
    rappel_envoye   BOOLEAN         NOT NULL    DEFAULT FALSE,
    CONSTRAINT pk_rendez_vous PRIMARY KEY (id_rdv),
    CONSTRAINT fk_rdv_patient FOREIGN KEY (id_patient)
        REFERENCES PATIENT (id_patient),
    CONSTRAINT fk_rdv_praticien FOREIGN KEY (id_praticien)
        REFERENCES PRATICIEN (id_praticien),
    CONSTRAINT fk_rdv_salle FOREIGN KEY (id_salle)
        REFERENCES SALLE (id_salle)
);

-- 4. Table CONSULTATION

CREATE TABLE CONSULTATION (
    id_consultation VARCHAR(12)     NOT NULL,
    motif           VARCHAR(255)    NULL,
    date_consultation TIMESTAMP     NOT NULL,
    id_rdv          VARCHAR(12)     NOT NULL,
    CONSTRAINT pk_consultation PRIMARY KEY (id_consultation),
    CONSTRAINT fk_consultation_rdv FOREIGN KEY (id_rdv)
        REFERENCES RENDEZ_VOUS (id_rdv)
);

-- 5. Table FACTURE

CREATE TABLE FACTURE (
    id_facture      VARCHAR(12)     NOT NULL,
    montant         DECIMAL(7,2)    NOT NULL,
    moyen_paiement  moyen_paiement_type NULL,
    date_facture    DATE            NOT NULL,
    id_consultation VARCHAR(12)     NOT NULL,
    CONSTRAINT pk_facture PRIMARY KEY (id_facture),
    CONSTRAINT fk_facture_consultation FOREIGN KEY (id_consultation)
        REFERENCES CONSULTATION (id_consultation),
    CONSTRAINT ck_facture_montant CHECK (montant >= 0)
);
-- 6. Table ORDONNANCE

CREATE TABLE ORDONNANCE (
    id_ordonnance   VARCHAR(12)     NOT NULL,
    date_emission   DATE            NOT NULL,
    id_consultation VARCHAR(12)     NOT NULL,
    fichier_pdf     BYTEA           NULL,
    CONSTRAINT pk_ordonnance PRIMARY KEY (id_ordonnance),
    CONSTRAINT fk_ordonnance_consultation FOREIGN KEY (id_consultation)
        REFERENCES CONSULTATION (id_consultation)
);

-- 7. Tables associatives (N-N)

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


-- 1. PERSONNE (10 personnes : 5 patients + 3 praticiens + 1 réceptionniste + 1 administrateur)
--    login (= adresse e-mail), mot_de_passe, role : compte du site web (NULL si la personne n'a pas de compte)
--    mots de passe hachés avec bcrypt (password_hash de PHP) ; mot de passe de démonstration : motdepasse123

INSERT INTO PERSONNE VALUES ('PER001', 'Dupont',    'Marie',    '1985-03-15', 'marie.dupont@mail.fr',    '0601020304', 'marie.dupont@mail.fr',    '$2y$10$fAmVunO.OB7AbvAGx3YkB.F62aY3F9W8wdSiPzY/gdYwh4F05Si1m', 'patient');
INSERT INTO PERSONNE VALUES ('PER002', 'Martin',    'Lucas',    '1990-07-22', 'lucas.martin@mail.fr',    '0612131415', 'lucas.martin@mail.fr',    '$2y$10$PexJg5arAxjftWfSnz./AOoZBpjpFbfaxQXPY.RSFrdHb3mQtmYji', 'patient');
INSERT INTO PERSONNE VALUES ('PER003', 'Bernard',   'Sophie',   '1978-11-30', 'sophie.bernard@mail.fr',  '0623242526', 'sophie.bernard@mail.fr',  '$2y$10$udE/a3bX5fwTdac3tSpG1.pMFdI2VgYMzEH5W4J81FGIXGQY3nw7K', 'patient');
INSERT INTO PERSONNE VALUES ('PER004', 'Petit',     'Thomas',   '2000-01-10', 'thomas.petit@mail.fr',    '0634353637', 'thomas.petit@mail.fr',    '$2y$10$sCP/8Q.FulmFEDT/KVpE8uHKF3Nf39YRDX9EpPMZE7CbtvWyvRN8K', 'patient');
INSERT INTO PERSONNE VALUES ('PER005', 'Leroy',     'Camille',  '1995-06-18', 'camille.leroy@mail.fr',   '0645464748', 'camille.leroy@mail.fr',   '$2y$10$flsG..8vOTT1Kj.GP8P4aeEcuEuK2mwPIkjPeLucfqqTb14pM8CLe', 'patient');
INSERT INTO PERSONNE VALUES ('PER006', 'Moreau',    'Jean',     '1970-09-05', 'jean.moreau@mail.fr',     '0656576869', 'jean.moreau@mail.fr',     '$2y$10$8lw4.Ptnrc4px4fbZ9OM..lH1eUmM.0AMv9Iy9lFyYyQaIQcYyN4q', 'praticien');
INSERT INTO PERSONNE VALUES ('PER007', 'Rousseau',  'Claire',   '1982-04-12', 'claire.rousseau@mail.fr', '0667687980', NULL,                      NULL,                                                           NULL);
INSERT INTO PERSONNE VALUES ('PER008', 'Faure',     'Antoine',  '1975-08-25', 'antoine.faure@mail.fr',   '0678798081', NULL,                      NULL,                                                           NULL);
INSERT INTO PERSONNE VALUES ('PER009', 'Girard',    'Nathalie', '1988-12-03', 'nathalie.girard@mail.fr', '0689900112', 'nathalie.girard@mail.fr', '$2y$10$Fb2nlV.3/aTpB9QDLv5b4u2uMcXe5RsywtWb1Jev6poxSYSXT9PMa', 'receptionniste');
INSERT INTO PERSONNE VALUES ('PER010', 'Lemoine',   'Pierre',   '1992-02-28', 'pierre.lemoine@mail.fr',  '0690011223', 'pierre.lemoine@mail.fr',  '$2y$10$BZ3ALOSNk2d.Yq.iZeijjeFI3E8p7vcmCM5wVXLJPMaule.PrMXV.', 'administrateur');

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

INSERT INTO MEDICAMENT VALUES ('MED001', 'Doliprane',      '1000mg');
INSERT INTO MEDICAMENT VALUES ('MED002', 'Amoxicilline',   '500mg');
INSERT INTO MEDICAMENT VALUES ('MED003', 'Ibuprofène',     '400mg');
INSERT INTO MEDICAMENT VALUES ('MED004', 'Oméprazole',     '20mg');
INSERT INTO MEDICAMENT VALUES ('MED005', 'Metformine',     '850mg');
INSERT INTO MEDICAMENT VALUES ('MED006', 'Ventoline',      '100µg');
INSERT INTO MEDICAMENT VALUES ('MED007', 'Lévothyrox',     '75µg');
INSERT INTO MEDICAMENT VALUES ('MED008', 'Bisoprolol',     '5mg');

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

-- 7b. RECEPTIONNISTE (1 réceptionniste hérite de PERSONNE)

INSERT INTO RECEPTIONNISTE VALUES ('PER009', 'ACCUEIL_01');

-- 8. RENDEZ_VOUS (8 rendez-vous ; dernier champ = rappel envoyé au patient)

INSERT INTO RENDEZ_VOUS VALUES ('RDV001', '2026-10-20 09:00:00', 'honore',   'QR_TOKEN_ABC001', 'PER001', 'PER006', 'SAL001', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV002', '2026-10-20 10:30:00', 'honore',   'QR_TOKEN_ABC002', 'PER002', 'PER007', 'SAL002', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV003', '2026-10-20 14:00:00', 'honore',   'QR_TOKEN_ABC003', 'PER003', 'PER006', 'SAL001', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV004', '2026-10-21 08:30:00', 'annule',   'QR_TOKEN_ABC004', 'PER004', 'PER008', 'SAL003', FALSE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV005', '2026-10-21 11:00:00', 'honore',   'QR_TOKEN_ABC005', 'PER005', 'PER007', 'SAL002', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV006', '2026-10-22 09:30:00', 'honore',   'QR_TOKEN_ABC006', 'PER001', 'PER008', 'SAL003', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV007', '2026-10-22 15:00:00', 'confirme', 'QR_TOKEN_ABC007', 'PER003', 'PER007', 'SAL004', TRUE);
INSERT INTO RENDEZ_VOUS VALUES ('RDV008', '2026-10-23 10:00:00', 'arrive',   'QR_TOKEN_ABC008', 'PER002', 'PER006', 'SAL005', FALSE);

-- 9. CONSULTATION (5 consultations : uniquement pour les RDV honorés)

INSERT INTO CONSULTATION VALUES ('CON001', 'Douleurs thoraciques',  '2026-10-20 09:15:00', 'RDV001');
INSERT INTO CONSULTATION VALUES ('CON002', 'Examen cutané annuel',  '2026-10-20 10:45:00', 'RDV002');
INSERT INTO CONSULTATION VALUES ('CON003', 'Suivi tension',         '2026-10-20 14:15:00', 'RDV003');
INSERT INTO CONSULTATION VALUES ('CON004', 'Bilan de routine',      '2026-10-21 11:15:00', 'RDV005');
INSERT INTO CONSULTATION VALUES ('CON005', 'Contrôle cardiaque',    '2026-10-22 09:45:00', 'RDV006');

-- 10. FACTURE (5 factures)

INSERT INTO FACTURE VALUES ('FAC001', 25.00, 'CB',      '2026-10-20', 'CON001');
INSERT INTO FACTURE VALUES ('FAC002', 50.00, 'cheque',  '2026-10-20', 'CON002');
INSERT INTO FACTURE VALUES ('FAC003', 25.00, 'especes', '2026-10-20', 'CON003');
INSERT INTO FACTURE VALUES ('FAC004', 50.00, 'CB',      '2026-10-21', 'CON004');
INSERT INTO FACTURE VALUES ('FAC005', 75.50, 'CB',      '2026-10-22', 'CON005');
-- 11. ORDONNANCE (4 ordonnances ; ORD001 contient le début d'un fichier PDF scanné)

INSERT INTO ORDONNANCE VALUES ('ORD001', '2026-10-20', 'CON001', decode('255044462D312E34', 'hex'));
INSERT INTO ORDONNANCE VALUES ('ORD002', '2026-10-20', 'CON002', NULL);
INSERT INTO ORDONNANCE VALUES ('ORD003', '2026-10-20', 'CON003', NULL);
INSERT INTO ORDONNANCE VALUES ('ORD004', '2026-10-21', 'CON004', NULL);

-- 12. REALISER (7 actes réalisés pendant les consultations)

INSERT INTO REALISER VALUES ('CON001', 'ACT001');
INSERT INTO REALISER VALUES ('CON001', 'ACT003');
INSERT INTO REALISER VALUES ('CON002', 'ACT004');
INSERT INTO REALISER VALUES ('CON003', 'ACT001');
INSERT INTO REALISER VALUES ('CON004', 'ACT002');
INSERT INTO REALISER VALUES ('CON004', 'ACT005');
INSERT INTO REALISER VALUES ('CON005', 'ACT003');

-- 13. PRESCRIRE (8 prescriptions)

INSERT INTO PRESCRIRE VALUES ('ORD001', 'MED001', '1 comprimé matin et soir',            2);
INSERT INTO PRESCRIRE VALUES ('ORD001', 'MED008', '1 comprimé le matin',                 1);
INSERT INTO PRESCRIRE VALUES ('ORD002', 'MED003', '1 comprimé si douleur (max 3/jour)',  1);
INSERT INTO PRESCRIRE VALUES ('ORD003', 'MED001', '1 comprimé matin midi et soir',       3);
INSERT INTO PRESCRIRE VALUES ('ORD003', 'MED004', '1 gélule avant le repas du soir',     1);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED002', '1 gélule matin midi et soir',         3);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED005', '1 comprimé matin et soir',            2);
INSERT INTO PRESCRIRE VALUES ('ORD004', 'MED006', '2 bouffées si besoin',                1);
