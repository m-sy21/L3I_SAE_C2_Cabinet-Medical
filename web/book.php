<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_patient();

    $doctorId = $_GET['doctor'] ?? $_POST['doctor'] ?? '';
    $doctorStmt = $pdo->prepare('SELECT pr.id_praticien, p.nom, p.prenom
        FROM PRATICIEN pr JOIN PERSONNE p ON p.id_personne = pr.id_praticien
        WHERE pr.id_praticien = :id');
    $doctorStmt->execute(['id'=>$doctorId]);
    $doctor = $doctorStmt->fetch();

    if (!$doctor) { http_response_code(404); exit('Médecin introuvable.'); }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $dateTime = str_replace('T', ' ', $_POST['date_heure'] ?? '');
        if (strtotime($dateTime) === false || strtotime($dateTime) <= time()) {
            $error = 'Choisissez une date et une heure dans le futur.';
        } else {
            try {
                $pdo->beginTransaction();
                $check = $pdo->prepare("SELECT 1 FROM RENDEZ_VOUS
                    WHERE id_praticien = :doctor AND date_heure = :dt
                    AND statut <> 'annule' FOR UPDATE");
                $check->execute(['doctor'=>$doctorId, 'dt'=>$dateTime]);
                if ($check->fetch()) {
                    $pdo->rollBack();
                    $error = 'Ce créneau semble déjà pris. Choisissez une autre heure.';
                } else {
                    //Salle libre à l'heure séléctionnée tirée au hasard)
                    $salleStmt = $pdo->prepare("SELECT s.id_salle FROM SALLE s
                        WHERE NOT EXISTS (
                            SELECT 1 FROM RENDEZ_VOUS r
                            WHERE r.id_salle = s.id_salle AND r.date_heure = :dt AND r.statut <> 'annule'
                        )
                        ORDER BY RANDOM() LIMIT 1");
                    $salleStmt->execute(['dt' => $dateTime]);
                    $idSalle = $salleStmt->fetchColumn();

                    if ($idSalle === false) {
                        $pdo->rollBack();
                        $error = 'Aucune salle disponible à cet horaire. Choisissez une autre heure.';
                    } else {
                        $rdvId = make_id('RDV', 9);
                        $token = bin2hex(random_bytes(24));
                        $stmt = $pdo->prepare("INSERT INTO RENDEZ_VOUS
                            (id_rdv, date_heure, statut, jeton_qrcode, id_patient, id_praticien, id_salle)
                            VALUES (:id, :dt, 'confirme', :token, :patient, :doctor, :id_salle)");
                        $stmt->execute([
                            'id'=>$rdvId, 'dt'=>$dateTime, 'token'=>$token,
                            'patient'=>$_SESSION['user']['id_personne'],
                            'doctor'=>$doctorId, 'id_salle'=>$idSalle
                        ]);
                        $pdo->commit();
                        flash('Votre demande de rendez-vous a été enregistrée.');
                        header('Location: appointments.php');
                        exit;
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Erreur lors de la réservation : ' . $e->getMessage();
            }
        }
    }
    $pageTitle = 'Prendre rendez-vous';
    require 'includes/header.php';
?>
    <section class="form-card">
        <h1>Prendre rendez-vous</h1>
        <p>Avec Dr <?= e($doctor['prenom'] . ' ' . $doctor['nom']) ?></p>
        <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
        <input type="hidden" name="doctor" value="<?= e($doctorId) ?>">
        <label>Date et heure<input type="datetime-local" name="date_heure" required min="<?= date('Y-m-d\TH:i') ?>" value="<?= e($_POST['date_heure'] ?? '') ?>"></label>
        <button class="button" type="submit">Confirmer le rendez-vous</button>
        </form>
        <p class="muted">Cette première version vérifie les rendez-vous du même médecin au même horaire exact. La durée des consultations n'est pas définie dans le schéma du rapport.</p>
    </section>
<?php require 'includes/footer.php'; ?>