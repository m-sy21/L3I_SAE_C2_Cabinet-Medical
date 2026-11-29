<?php
    require_once __DIR__ . '/../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    require_praticien();

    $idRdv = $_GET['id_rdv'] ?? $_POST['id_rdv'] ?? '';

    $stmt = $pdo->prepare("SELECT r.id_rdv, r.date_heure, r.statut,
                                  pat.nom AS nom_patient, pat.prenom AS prenom_patient,
                                  sa.numero AS numero_salle, c.id_consultation
                           FROM RENDEZ_VOUS r
                           JOIN PERSONNE pat ON pat.id_personne = r.id_patient
                           LEFT JOIN SALLE sa ON sa.id_salle = r.id_salle
                           LEFT JOIN CONSULTATION c ON c.id_rdv = r.id_rdv
                           WHERE r.id_rdv = :rdv AND r.id_praticien = :praticien
                           ORDER BY c.date_consultation DESC
                           LIMIT 1");
    $stmt->execute(['rdv' => $idRdv, 'praticien' => $_SESSION['user']['id_personne']]);
    $rdv = $stmt->fetch();
    if (!$rdv) { http_response_code(404); exit('Rendez-vous introuvable.'); }

    $idOrdonnance = null;
    if ($rdv['id_consultation'] !== null) {
        $stmt = $pdo->prepare("SELECT id_ordonnance FROM ORDONNANCE
                               WHERE id_consultation = :consultation
                               ORDER BY date_emission DESC LIMIT 1");
        $stmt->execute(['consultation' => $rdv['id_consultation']]);
        $idOrdonnance = $stmt->fetchColumn() ?: null;
    }

    $stmt = $pdo->query('SELECT id_medicament, nom, dosage FROM MEDICAMENT ORDER BY nom');
    $medicaments = $stmt->fetchAll();

    $prescrits = [];
    $posologies = [];
    if ($idOrdonnance !== null) {
        $stmt = $pdo->prepare('SELECT id_medicament, posologie, quantite FROM PRESCRIRE WHERE id_ordonnance = :ordonnance');
        $stmt->execute(['ordonnance' => $idOrdonnance]);
        foreach ($stmt->fetchAll() as $row) {
            $prescrits[$row['id_medicament']] = (int) $row['quantite'];
            $posologies[$row['id_medicament']] = (string) $row['posologie'];
        }
    }

    $quantites = [];
    foreach ($medicaments as $m) {
        $quantites[$m['id_medicament']] = $prescrits[$m['id_medicament']] ?? 0;
    }

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $posted = $_POST['quantites'] ?? [];
        $posted = is_array($posted) ? $posted : [];
        foreach ($medicaments as $m) {
            $value = filter_var($posted[$m['id_medicament']] ?? 0, FILTER_VALIDATE_INT);
            $quantites[$m['id_medicament']] = $value === false ? 0 : max(0, min(99, (int) $value));
        }

        try {
            $pdo->beginTransaction();

            $check = $pdo->prepare('SELECT 1 FROM RENDEZ_VOUS
                                    WHERE id_rdv = :rdv AND id_praticien = :praticien FOR UPDATE');
            $check->execute(['rdv' => $idRdv, 'praticien' => $_SESSION['user']['id_personne']]);
            if (!$check->fetchColumn()) {
                throw new RuntimeException('Rendez-vous introuvable.');
            }

            $check = $pdo->prepare('SELECT id_consultation FROM CONSULTATION WHERE id_rdv = :rdv');
            $check->execute(['rdv' => $idRdv]);
            $idConsultation = $check->fetchColumn();
            if ($idConsultation === false) {
                $idConsultation = make_id('CON', 9);
                $stmt = $pdo->prepare("INSERT INTO CONSULTATION
                    (id_consultation, motif, date_consultation, id_rdv)
                    VALUES (:id, NULL, CURRENT_TIMESTAMP, :rdv)");
                $stmt->execute(['id' => $idConsultation, 'rdv' => $idRdv]);
            }

            $stmt = $pdo->prepare("SELECT id_ordonnance FROM ORDONNANCE
                                   WHERE id_consultation = :consultation
                                   ORDER BY date_emission DESC LIMIT 1");
            $stmt->execute(['consultation' => $idConsultation]);
            $idOrdonnance = $stmt->fetchColumn();
            if ($idOrdonnance === false) {
                $idOrdonnance = make_id('ORD', 9);
                $stmt = $pdo->prepare("INSERT INTO ORDONNANCE
                    (id_ordonnance, date_emission, id_consultation)
                    VALUES (:id, CURRENT_DATE, :consultation)");
                $stmt->execute(['id' => $idOrdonnance, 'consultation' => $idConsultation]);
            }

            $stmt = $pdo->prepare('DELETE FROM PRESCRIRE WHERE id_ordonnance = :ordonnance');
            $stmt->execute(['ordonnance' => $idOrdonnance]);

            $stmt = $pdo->prepare("INSERT INTO PRESCRIRE
                (id_ordonnance, id_medicament, posologie, quantite)
                VALUES (:ordonnance, :medicament, :posologie, :quantite)");
            foreach ($quantites as $idMedicament => $quantite) {
                if ($quantite <= 0) { continue; }
                $stmt->execute([
                    'ordonnance' => $idOrdonnance,
                    'medicament' => $idMedicament,
                    'posologie' => $posologies[$idMedicament] ?? 'À préciser',
                    'quantite' => $quantite
                ]);
            }

            $pdo->commit();
            flash('Ordonnance enregistrée.');
            redirect('ordonnance.php', '?id_rdv=' . urlencode($idRdv));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $error = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }

    $pageTitle = 'Ordonnance';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Ordonnance</h1>
  <div class="card">
    <h2>RDV du <?= e(date('d/m/Y H:i', strtotime($rdv['date_heure']))) ?> avec <?= e($rdv['prenom_patient'] . ' ' . $rdv['nom_patient']) ?></h2>
    <p><?= e($rdv['statut']) ?><?php if ($rdv['numero_salle'] !== null): ?> · Salle <?= e($rdv['numero_salle']) ?><?php endif; ?></p>
    <p><a class="text-link" href="<?= url('doctor_appointments.php') ?>"><?= icone_fleche('gauche') ?> Mes rendez-vous</a></p>
  </div>

  <h2>Médicaments</h2>
  <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
  <form method="post">
    <input type="hidden" name="id_rdv" value="<?= e($idRdv) ?>">
    <div class="table-wrap"><table>
    <thead><tr><th>Médicament</th><th>Dosage</th><th>Posologie</th><th>Quantité</th></tr></thead>
    <tbody>
    <?php foreach ($medicaments as $m): ?>
      <?php $idMedicament = $m['id_medicament']; ?>
      <tr>
        <td><?= e($m['nom']) ?></td>
        <td><?= e($m['dosage'] ?? 'Non renseigné') ?></td>
        <td><?= e($posologies[$idMedicament] ?? 'À préciser') ?></td>
        <td>
          <div class="qty">
            <button class="qty-button" type="button" data-target="qty-<?= e($idMedicament) ?>" data-step="-1" aria-label="Diminuer la quantité de <?= e($m['nom']) ?>">−</button>
            <input id="qty-<?= e($idMedicament) ?>" name="quantites[<?= e($idMedicament) ?>]" type="number" min="0" max="99" value="<?= (int) $quantites[$idMedicament] ?>" aria-label="Quantité de <?= e($m['nom']) ?>">
            <button class="qty-button" type="button" data-target="qty-<?= e($idMedicament) ?>" data-step="1" aria-label="Augmenter la quantité de <?= e($m['nom']) ?>">+</button>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <p><button class="button" type="submit">Enregistrer l'ordonnance</button></p>
  </form>

  <script>
    document.querySelectorAll('.qty-button').forEach(function (button) {
      button.addEventListener('click', function () {
        var input = document.getElementById(button.dataset.target);
        var step = parseInt(button.dataset.step, 10);
        var value = parseInt(input.value, 10);
        if (isNaN(value)) value = 0;
        input.value = Math.max(0, Math.min(99, value + step));
      });
    });
  </script>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>
