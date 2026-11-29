<?php
    require_once __DIR__ . '/../../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    require_role('administrateur');

    $stmt = $pdo->query("SELECT p.nom, p.prenom,
                                COUNT(r.id_rdv) AS nb_rdv,
                                SUM(CASE WHEN r.statut = 'annule' THEN 1 ELSE 0 END) AS rdv_annules
                         FROM PRATICIEN pr
                         JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                         LEFT JOIN RENDEZ_VOUS r ON r.id_praticien = pr.id_praticien
                         GROUP BY p.id_personne, p.nom, p.prenom
                         ORDER BY nb_rdv DESC, p.nom");
    $medecins = $stmt->fetchAll();

    $stmt = $pdo->query("SELECT a.libelle, COUNT(*) AS nb_realisations, SUM(a.tarif) AS montant_total
                         FROM REALISER re
                         JOIN ACTE_MEDICAL a ON a.id_acte = re.id_acte
                         GROUP BY a.id_acte, a.libelle
                         ORDER BY nb_realisations DESC, montant_total DESC
                         LIMIT 3");
    $actes = $stmt->fetchAll();

    $pageTitle = 'Statistiques du cabinet';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Statistiques du cabinet</h1>
  <div class="grid two statistiques">
    <section class="card">
      <h2>Rendez-vous par médecin</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Médecin</th><th>Rendez-vous</th><th>Annulés</th></tr></thead>
        <tbody>
        <?php foreach ($medecins as $m): ?>
          <tr>
            <td>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></td>
            <td><?= (int) $m['nb_rdv'] ?></td>
            <td><?= (int) $m['rdv_annules'] ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
    <section class="card">
      <h2>Actes les plus réalisés</h2>
      <div class="table-wrap"><table>
        <thead><tr><th>Acte</th><th>Réalisations</th><th>Total</th></tr></thead>
        <tbody>
        <?php foreach ($actes as $a): ?>
          <tr>
            <td><?= e($a['libelle']) ?></td>
            <td><?= (int) $a['nb_realisations'] ?></td>
            <td><?= e(number_format((float) $a['montant_total'], 2, ',', ' ')) ?> €</td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    </section>
  </div>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>
