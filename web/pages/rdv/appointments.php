<?php
  require_once __DIR__ . '/../../config.php';
  require_once ROOT_PATH . '/includes/functions.php';
  require_patient();

  $stmt = $pdo->prepare("SELECT r.id_rdv, r.date_heure, r.statut, r.id_praticien, r.jeton_qrcode, r.id_salle,
                              p.nom, p.prenom, COALESCE(s.libelle, 'Généraliste') AS specialite,
                              sa.numero AS numero_salle
                      FROM RENDEZ_VOUS r
                      JOIN PRATICIEN pr ON pr.id_praticien = r.id_praticien
                      JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                      LEFT JOIN SPECIALITE s ON s.id_specialite = pr.id_specialite
                      LEFT JOIN SALLE sa ON sa.id_salle = r.id_salle
                      WHERE r.id_patient = :patient
                      ORDER BY r.date_heure DESC");
  $stmt->execute(['patient'=>$_SESSION['user']['id_personne']]);
  $rows = $stmt->fetchAll();

  $stmt = $pdo->prepare("SELECT c.date_consultation, c.motif, p.nom, p.prenom
                         FROM CONSULTATION c
                         JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                         JOIN PRATICIEN pr ON pr.id_praticien = r.id_praticien
                         JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                         WHERE r.id_patient = :patient
                         ORDER BY c.date_consultation DESC");
  $stmt->execute(['patient'=>$_SESSION['user']['id_personne']]);
  $consultations = $stmt->fetchAll();

  $libelles = ['confirme'=>'Confirmé', 'arrive'=>'Arrivé', 'honore'=>'Honoré', 'annule'=>'Annulé'];
  $pageTitle = 'Mes rendez-vous';
  require ROOT_PATH . '/includes/header.php';
?>
  <h1>Mes rendez-vous</h1>
  <p><a class="button" href="<?= url('doctors.php') ?>">+ Prendre un rendez-vous</a></p>
  <?php if (!$rows): ?><div class="card"><p>Vous n'avez pas encore de rendez-vous.</p></div><?php endif; ?>
  <div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Médecin</th><th>Spécialité</th><th>Salle</th><th>Statut</th><th>QR code</th><th>Action</th></tr></thead>
  <tbody>
  <?php
      foreach ($rows as $r):
      $actif = in_array($r['statut'], ['confirme', 'arrive'], true) && strtotime($r['date_heure']) > time();
  ?>
  <tr>
  <td><?= e(date('d/m/Y H:i', strtotime($r['date_heure']))) ?></td>
  <td>Dr <?= e($r['prenom'] . ' ' . $r['nom']) ?></td>
  <td><?= e($r['specialite']) ?></td>
  <td><?= e($r['numero_salle'] ?? 'Non renseignée') ?></td>
  <td><span class="badge badge-<?= e($r['statut']) ?>"><?= e($libelles[$r['statut']] ?? $r['statut']) ?></span></td>
  <td>
  <?php if ($actif): ?>
    <img src="https://api.qrserver.com/v1/create-qr-code/?size=120x120&amp;data=<?= urlencode($r['jeton_qrcode']) ?>"
         alt="QR code du rendez-vous" width="120" height="120"><br>
    <small><code><?= e($r['jeton_qrcode']) ?></code></small>
  <?php else: ?>Aucun<?php endif; ?>
  </td>
  <td>
  <?php if ($actif): ?>
    <div class="actions-rdv">
      <?php if ($r['statut'] === 'confirme'): ?>
        <a class="pill pill-modifier" href="<?= url('modifier_rdv.php') ?>?id=<?= e($r['id_rdv']) ?>">Modifier</a>
      <?php endif; ?>
      <form method="post" action="<?= url('cancel.php') ?>" onsubmit="return confirm('Annuler ce rendez-vous ?')">
        <input type="hidden" name="id_rdv" value="<?= e($r['id_rdv']) ?>">
        <button class="pill pill-annuler" type="submit">Annuler</button>
      </form>
    </div>
  <?php else: ?>Aucune action<?php endif; ?>
  </td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>

  <h2>Mes consultations</h2>
  <?php if (!$consultations): ?><div class="card"><p>Vous n'avez pas encore de consultation.</p></div><?php endif; ?>
  <?php if ($consultations): ?>
  <div class="table-wrap"><table>
  <thead><tr><th>Date</th><th>Médecin</th><th>Motif</th></tr></thead>
  <tbody>
  <?php foreach ($consultations as $c): ?>
  <tr>
    <td><?= e(date('d/m/Y H:i', strtotime($c['date_consultation']))) ?></td>
    <td>Dr <?= e($c['prenom'] . ' ' . $c['nom']) ?></td>
    <td><?= e($c['motif'] ?? 'Non renseigné') ?></td>
  </tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>