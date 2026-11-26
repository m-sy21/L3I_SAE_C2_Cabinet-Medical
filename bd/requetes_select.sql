-- =====================================================================
--  SAÉ Cabinet médical - Les 10 requêtes SELECT (PostgreSQL)
--  Chaque requête répond à la question correspondante de la partie 5.2
-- =====================================================================

-- Question 1. Quel rendez-vous correspond au QR code « QR_TOKEN_ABC007 » scanné
-- à l'accueil, avec le patient, le praticien, la salle et l'heure ?
-- Contexte : serveur applicatif (commande SCAN) - jointures multiples
SELECT r.id_rdv, r.date_heure, r.statut,
       pat.nom AS nom_patient, pat.prenom AS prenom_patient,
       med.nom AS nom_praticien, s.numero AS salle
FROM RENDEZ_VOUS r
JOIN PERSONNE pat ON pat.id_personne = r.id_patient
JOIN PERSONNE med ON med.id_personne = r.id_praticien
LEFT JOIN SALLE s ON s.id_salle = r.id_salle
WHERE r.jeton_qrcode = 'QR_TOKEN_ABC007';

-- Question 2. Quel est le planning du Dr Moreau (PER006) pour la journée du
-- 20/10/2026, trié par heure, sans les rendez-vous annulés ?
-- Contexte : serveur applicatif (commande PLANNING) - jointure, tri
SELECT CAST(r.date_heure AS TIME) AS heure, p.nom, p.prenom, r.statut, s.numero AS salle
FROM RENDEZ_VOUS r
JOIN PERSONNE p ON p.id_personne = r.id_patient
LEFT JOIN SALLE s ON s.id_salle = r.id_salle
WHERE r.id_praticien = 'PER006'
  AND CAST(r.date_heure AS DATE) = '2026-10-20'
  AND r.statut <> 'annule'
ORDER BY r.date_heure;

-- Question 3. Quels patients sont arrivés au cabinet et attendent d'être reçus,
-- avec leur médecin et leur salle ?
-- Contexte : serveur applicatif (salle d'attente) - jointures
SELECT p.nom, p.prenom, r.date_heure, med.nom AS medecin, s.numero AS salle
FROM RENDEZ_VOUS r
JOIN PERSONNE p ON p.id_personne = r.id_patient
JOIN PERSONNE med ON med.id_personne = r.id_praticien
LEFT JOIN SALLE s ON s.id_salle = r.id_salle
WHERE r.statut = 'arrive'
ORDER BY r.date_heure;

-- Question 4. Quelles salles sont libres le 20/10/2026 à 9h00 ?
-- Contexte : serveur applicatif (commande RDV) - REQUÊTE IMBRIQUÉE (NOT EXISTS)
SELECT s.id_salle, s.numero
FROM SALLE s
WHERE NOT EXISTS (
    SELECT 1 FROM RENDEZ_VOUS r
    WHERE r.id_salle = s.id_salle
      AND r.date_heure = '2026-10-20 09:00:00'
      AND r.statut <> 'annule')
ORDER BY s.numero;

-- Question 5. Quels sont les rendez-vous de la patiente connectée avec le login
-- « marie.dupont@mail.fr », avec le médecin et sa spécialité ?
-- Contexte : serveur web (espace patient) - jointures, LEFT JOIN
SELECT r.date_heure, r.statut, med.nom AS medecin,
       COALESCE(sp.libelle, 'Généraliste') AS specialite
FROM PERSONNE pat
JOIN RENDEZ_VOUS r ON r.id_patient = pat.id_personne
JOIN PRATICIEN pr ON pr.id_praticien = r.id_praticien
JOIN PERSONNE med ON med.id_personne = pr.id_praticien
LEFT JOIN SPECIALITE sp ON sp.id_specialite = pr.id_specialite
WHERE pat.login = 'marie.dupont@mail.fr'
ORDER BY r.date_heure DESC;

-- Question 6. Quels médecins exercent au cabinet et quelle est leur spécialité ?
-- Contexte : serveur web (page « Chercher un médecin ») - héritage PERSONNE/PRATICIEN
SELECT p.nom, p.prenom, COALESCE(sp.libelle, 'Généraliste') AS specialite
FROM PRATICIEN pr
JOIN PERSONNE p ON p.id_personne = pr.id_praticien
LEFT JOIN SPECIALITE sp ON sp.id_specialite = pr.id_specialite
ORDER BY specialite, p.nom;

-- Question 7. Quels médicaments ont été prescrits à la patiente Sophie Bernard
-- (PER003), avec la posologie et la quantité ?
-- Contexte : serveur web (page « Mes ordonnances ») - association N-N PRESCRIRE
SELECT o.date_emission, m.nom AS medicament, m.dosage, pr.posologie, pr.quantite
FROM PRESCRIRE pr
JOIN MEDICAMENT m ON m.id_medicament = pr.id_medicament
JOIN ORDONNANCE o ON o.id_ordonnance = pr.id_ordonnance
JOIN CONSULTATION c ON c.id_consultation = o.id_consultation
JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
WHERE r.id_patient = 'PER003'
ORDER BY o.date_emission DESC, m.nom;

-- Question 8. Combien de factures la patiente Marie Dupont (PER001) a-t-elle
-- reçues et quel montant total a-t-elle payé ?
-- Contexte : serveur web (page « Mes paiements ») - REQUÊTE D'AGRÉGAT (COUNT, SUM)
SELECT COUNT(f.id_facture) AS nb_factures,
       COALESCE(SUM(f.montant), 0) AS total_paye
FROM FACTURE f
JOIN CONSULTATION c ON c.id_consultation = f.id_consultation
JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
WHERE r.id_patient = 'PER001';

-- Question 9. Pour chaque praticien, combien de rendez-vous a-t-il eus et
-- combien ont été annulés ?
-- Contexte : hors contexte (statistiques) - AGRÉGAT + GROUP BY
SELECT p.nom, p.prenom,
       COUNT(r.id_rdv) AS nb_rdv,
       SUM(CASE WHEN r.statut = 'annule' THEN 1 ELSE 0 END) AS rdv_annules
FROM PRATICIEN pr
JOIN PERSONNE p ON p.id_personne = pr.id_praticien
LEFT JOIN RENDEZ_VOUS r ON r.id_praticien = pr.id_praticien
GROUP BY p.id_personne, p.nom, p.prenom
ORDER BY nb_rdv DESC, p.nom;

-- Question 10. Quels sont les 3 actes médicaux les plus réalisés et combien
-- ont-ils rapporté au total ?
-- Contexte : hors contexte (statistiques) - AGRÉGAT + GROUP BY + tri + LIMIT
SELECT a.libelle, COUNT(*) AS nb_realisations, SUM(a.tarif) AS montant_total
FROM REALISER re
JOIN ACTE_MEDICAL a ON a.id_acte = re.id_acte
GROUP BY a.id_acte, a.libelle
ORDER BY nb_realisations DESC, montant_total DESC
LIMIT 3;
