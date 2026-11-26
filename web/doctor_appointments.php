<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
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

    $pageTitle = 'Mes rendez-vous';
    require 'includes/header.php';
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
    <td><?= e($r['statut']) ?></td>
    <td><a class="text-link" href="ordonnance.php?id_rdv=<?= urlencode($r['id_rdv']) ?>">Ordonnance →</a></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php require 'includes/footer.php'; ?>
