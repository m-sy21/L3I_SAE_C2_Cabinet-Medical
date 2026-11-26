<?php
  require_once 'config.php';
  require_once 'includes/functions.php';
  require_patient();

    $idPatient = $_SESSION['user']['id_personne'];

    $stmt = $pdo->prepare("SELECT o.id_ordonnance, o.date_emission, p.nom, p.prenom,
                                  COALESCE(s.libelle, 'Généraliste') AS specialite
                          FROM ORDONNANCE o
                          JOIN CONSULTATION c ON c.id_consultation = o.id_consultation
                          JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                          JOIN PRATICIEN pr ON pr.id_praticien = r.id_praticien
                          JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                          LEFT JOIN SPECIALITE s ON s.id_specialite = pr.id_specialite
                          WHERE r.id_patient = :patient
                          ORDER BY o.date_emission DESC");
    $stmt->execute(['patient' => $idPatient]);
    $ordonnances = $stmt->fetchAll();

    // Médicaments prescrits (PRESCRIRE + MEDICAMENT), regroupés par ordonnance
    $stmt = $pdo->prepare("SELECT pre.id_ordonnance, m.nom, m.dosage, pre.posologie, pre.quantite
                          FROM PRESCRIRE pre
                          JOIN MEDICAMENT m ON m.id_medicament = pre.id_medicament
                          JOIN ORDONNANCE o ON o.id_ordonnance = pre.id_ordonnance
                          JOIN CONSULTATION c ON c.id_consultation = o.id_consultation
                          JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                          WHERE r.id_patient = :patient
                          ORDER BY m.nom");
    $stmt->execute(['patient' => $idPatient]);
    $medicaments = [];
    foreach ($stmt->fetchAll() as $m) {
        $medicaments[$m['id_ordonnance']][] = $m;
    }

    $pageTitle = 'Mes ordonnances';
    require 'includes/header.php';
?>
  <h1>Mes ordonnances</h1>
  <?php if (!$ordonnances): ?><div class="card"><p>Vous n'avez pas encore d'ordonnance.</p></div><?php endif; ?>

  <?php foreach ($ordonnances as $o): ?>
  <div class="card">
    <h2>Ordonnance du <?= e(date('d/m/Y', strtotime($o['date_emission']))) ?></h2>
    <p>Dr <?= e($o['prenom'] . ' ' . $o['nom']) ?> (<?= e($o['specialite']) ?>)</p>
    <div class="table-wrap"><table>
    <thead><tr><th>Médicament</th><th>Dosage</th><th>Posologie</th><th>Quantité</th></tr></thead>
    <tbody>
    <?php foreach ($medicaments[$o['id_ordonnance']] ?? [] as $m): ?>
    <tr>
      <td><?= e($m['nom']) ?></td>
      <td><?= e($m['dosage'] ?? 'Non renseigné') ?></td>
      <td><?= e($m['posologie']) ?></td>
      <td><?= e($m['quantite']) ?></td>
    </tr>
    <?php endforeach; ?>
    </tbody></table></div>
  </div>
  <?php endforeach; ?>
  <?php require 'includes/footer.php'; ?>