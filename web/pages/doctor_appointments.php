<?php
    require_once __DIR__ . '/../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    require_praticien();

    $stmt = $pdo->prepare("SELECT r.id_rdv, r.date_heure, r.statut,
                                  p.nom, p.prenom, sa.numero AS numero_salle
                          FROM RENDEZ_VOUS r
                          JOIN PERSONNE p ON p.id_personne = r.id_patient
                          LEFT JOIN SALLE sa ON sa.id_salle = r.id_salle
                          WHERE r.id_praticien = :praticien
                          ORDER BY r.date_heure DESC");
    $stmt->execute(['praticien' => $_SESSION['user']['id_personne']]);
    $rows = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT c.date_consultation, c.motif, p.nom, p.prenom
                           FROM CONSULTATION c
                           JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                           JOIN PERSONNE p ON p.id_personne = r.id_patient
                           WHERE r.id_praticien = :praticien
                           ORDER BY c.date_consultation DESC");
    $stmt->execute(['praticien' => $_SESSION['user']['id_personne']]);
    $consultations = $stmt->fetchAll();

    $libelles = ['confirme' => 'Confirmé', 'arrive' => 'Arrivé', 'honore' => 'Honoré', 'annule' => 'Annulé'];
    $pageTitle = 'Mes rendez-vous';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Mes rendez-vous</h1>
  <?php if (!$rows): ?><div class="card"><p>Vous n'avez pas encore de rendez-vous.</p></div><?php endif; ?>
  <div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Patient</th><th>Salle</th><th>Statut</th><th>Action</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
  <tr>
    <td><?= e(date('d/m/Y H:i', strtotime($r['date_heure']))) ?></td>
    <td><?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
    <td><?= e($r['numero_salle'] ?? 'Non renseignée') ?></td>
    <td><span class="badge badge-<?= e($r['statut']) ?>"><?= e($libelles[$r['statut']] ?? $r['statut']) ?></span></td>
    <td><a class="text-link" href="<?= url('ordonnance.php') ?>?id_rdv=<?= urlencode($r['id_rdv']) ?>">Ordonnance <?= icone_fleche('droite') ?></a></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>

  <h2>Mes consultations</h2>
  <?php if (!$consultations): ?><div class="card"><p>Vous n'avez pas encore de consultation.</p></div><?php endif; ?>
  <?php if ($consultations): ?>
  <div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Patient</th><th>Motif</th></tr></thead>
  <tbody>
  <?php foreach ($consultations as $c): ?>
  <tr>
    <td><?= e(date('d/m/Y H:i', strtotime($c['date_consultation']))) ?></td>
    <td><?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
    <td><?= e($c['motif'] ?? 'Non renseigné') ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>
