<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_patient();

    $idPatient = $_SESSION['user']['id_personne'];
    $idRdv = $_GET['id'] ?? $_POST['id_rdv'] ?? '';

    // Le rendez-vous doit appartenir au patient connecté, être confirmé et à venir
    $stmt = $pdo->prepare("SELECT r.id_rdv, r.date_heure, r.id_praticien, p.nom, p.prenom, s.numero AS salle
                           FROM RENDEZ_VOUS r
                           JOIN PERSONNE p ON p.id_personne = r.id_praticien
                           LEFT JOIN SALLE s ON s.id_salle = r.id_salle
                           WHERE r.id_rdv = :id AND r.id_patient = :patient
                           AND r.statut = 'confirme' AND r.date_heure > CURRENT_TIMESTAMP");
    $stmt->execute(['id' => $idRdv, 'patient' => $idPatient]);
    $rdv = $stmt->fetch();

    if (!$rdv) {
        flash('Rendez-vous introuvable ou non modifiable.', 'error');
        header('Location: appointments.php');
        exit;
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $dateTime = str_replace('T', ' ', $_POST['date_heure'] ?? '');

        if (strtotime($dateTime) === false || strtotime($dateTime) <= time()) {
            $error = 'Choisissez une date et une heure dans le futur.';
        } elseif (strtotime($dateTime) === strtotime($rdv['date_heure'])) {
            $error = "C'est déjà l'horaire de votre rendez-vous.";
        } else {
            try {
                $pdo->beginTransaction();

                // 1) Le médecin est-il libre à la nouvelle heure ? (sans compter ce rendez-vous)
                $check = $pdo->prepare("SELECT 1 FROM RENDEZ_VOUS
                    WHERE id_praticien = :doctor AND date_heure = :dt
                    AND statut <> 'annule' AND id_rdv <> :id FOR UPDATE");
                $check->execute(['doctor' => $rdv['id_praticien'], 'dt' => $dateTime, 'id' => $idRdv]);

                if ($check->fetch()) {
                    $pdo->rollBack();
                    $error = 'Le médecin a déjà un rendez-vous à cette heure. Choisissez un autre horaire.';
                } else {
                    // 2) Une salle libre à la nouvelle heure
                    $salleStmt = $pdo->prepare("SELECT s.id_salle FROM SALLE s
                        WHERE NOT EXISTS (
                            SELECT 1 FROM RENDEZ_VOUS r
                            WHERE r.id_salle = s.id_salle AND r.date_heure = :dt
                            AND r.statut <> 'annule' AND r.id_rdv <> :id
                        )
                        ORDER BY RANDOM() LIMIT 1");
                    $salleStmt->execute(['dt' => $dateTime, 'id' => $idRdv]);
                    $idSalle = $salleStmt->fetchColumn();

                    if ($idSalle === false) {
                        $pdo->rollBack();
                        $error = 'Aucune salle disponible à cet horaire. Choisissez une autre heure.';
                    } else {
                        // 3) Mise à jour (le QR code reste le même)
                        $upd = $pdo->prepare("UPDATE RENDEZ_VOUS
                            SET date_heure = :dt, id_salle = :salle
                            WHERE id_rdv = :id AND id_patient = :patient AND statut = 'confirme'");
                        $upd->execute(['dt' => $dateTime, 'salle' => $idSalle,
                                       'id' => $idRdv, 'patient' => $idPatient]);
                        $pdo->commit();
                        flash('Rendez-vous déplacé au ' . date('d/m/Y à H:i', strtotime($dateTime)) . '.');
                        header('Location: appointments.php');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Erreur lors de la modification : ' . $e->getMessage();
            }
        }
    }

    $pageTitle = 'Modifier mon rendez-vous';
    require 'includes/header.php';
?>
<section class="form-card">
  <h1>Modifier mon rendez-vous</h1>
  <p>
    Avec <strong>Dr <?= e($rdv['prenom'] . ' ' . $rdv['nom']) ?></strong><br>
    Actuellement le <strong><?= e(date('d/m/Y à H:i', strtotime($rdv['date_heure']))) ?></strong>
    (salle <?= e($rdv['salle'] ?? 'Non renseignée') ?>)
  </p>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="id_rdv" value="<?= e($rdv['id_rdv']) ?>">
    <label>Nouvelle date et heure
      <input type="datetime-local" name="date_heure" required min="<?= date('Y-m-d\TH:i') ?>"
             value="<?= e($_POST['date_heure'] ?? date('Y-m-d\TH:i', strtotime($rdv['date_heure']))) ?>">
    </label>
    <div class="actions" style="margin-top:0">
      <button class="button" type="submit">Enregistrer la modification</button>
      <a class="button secondary" href="appointments.php">Retour</a>
    </div>
  </form>
  <p class="muted">Votre QR code reste le même : inutile de le réimprimer.</p>
</section>
<?php require 'includes/footer.php'; ?>