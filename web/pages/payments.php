<?php
  require_once __DIR__ . '/../config.php';
  require_once ROOT_PATH . '/includes/functions.php';
  require_patient();

    $idPatient = $_SESSION['user']['id_personne'];
    $moyens = ['CB' => 'Carte bancaire', 'cheque' => 'Chèque', 'especes' => 'Espèces'];
    $stmt = $pdo->prepare("SELECT COUNT(f.id_facture) AS nb_factures,
                                  COALESCE(SUM(f.montant), 0) AS total
                          FROM FACTURE f
                          JOIN CONSULTATION c ON c.id_consultation = f.id_consultation
                          JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                          WHERE r.id_patient = :patient");
    $stmt->execute(['patient' => $idPatient]);
    $resume = $stmt->fetch();

    $stmt = $pdo->prepare("SELECT f.id_facture, f.date_facture, f.montant, f.moyen_paiement,
                                  p.nom, p.prenom
                          FROM FACTURE f
                          JOIN CONSULTATION c ON c.id_consultation = f.id_consultation
                          JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                          JOIN PERSONNE p ON p.id_personne = r.id_praticien
                          WHERE r.id_patient = :patient
                          ORDER BY f.date_facture DESC");
    $stmt->execute(['patient' => $idPatient]);
    $factures = $stmt->fetchAll();

    $pageTitle = 'Mes paiements';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Mes paiements</h1>
  <div class="card">
    <p>Factures reçues : <strong><?= e($resume['nb_factures']) ?></strong></p>
    <p>Montant total des factures : <strong><?= e(number_format((float)$resume['total'], 2, ',', ' ')) ?> €</strong></p>
  </div>

  <?php if (!$factures): ?><div class="card"><p>Vous n'avez pas encore de facture.</p></div><?php endif; ?>
  <div class="table-wrap"><table>
  <thead><tr><th>Facture</th><th>Date</th><th>Médecin</th><th>Montant</th><th>Paiement</th></tr></thead>
  <tbody>
  <?php foreach ($factures as $f): ?>
  <tr>
    <td><?= e($f['id_facture']) ?></td>
    <td><?= e(date('d/m/Y', strtotime($f['date_facture']))) ?></td>
    <td>Dr <?= e($f['prenom'] . ' ' . $f['nom']) ?></td>
    <td><?= e(number_format((float)$f['montant'], 2, ',', ' ')) ?> €</td>
    <?php $moyen = $f['moyen_paiement'] ?? ''; ?>
    <td><?= e($moyens[$moyen] ?? ($moyen !== '' ? $moyen : 'Non renseigné')) ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>