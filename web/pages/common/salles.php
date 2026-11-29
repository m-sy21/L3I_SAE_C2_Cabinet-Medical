<?php
    require_once __DIR__ . '/../../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    require_role('administrateur', 'receptionniste');

    $dateTime = str_replace('T', ' ', trim($_GET['date_heure'] ?? ''));
    $valide = $dateTime !== '' && strtotime($dateTime) !== false;
    $salles = [];
    if ($valide) {
        $stmt = $pdo->prepare("SELECT s.id_salle, s.numero
                               FROM SALLE s
                               WHERE NOT EXISTS (
                                   SELECT 1 FROM RENDEZ_VOUS r
                                   WHERE r.id_salle = s.id_salle
                                     AND r.date_heure = :dt
                                     AND r.statut <> 'annule'
                               )
                               ORDER BY s.numero");
        $stmt->execute(['dt' => $dateTime]);
        $salles = $stmt->fetchAll();
    }

    $pageTitle = 'Salles libres';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Salles libres</h1>
  <form method="get" class="search">
    <input type="datetime-local" name="date_heure" value="<?= e(str_replace(' ', 'T', $dateTime)) ?>" required>
    <button class="button" type="submit">Vérifier</button>
  </form>

  <?php if ($valide): ?>
    <p class="muted">Créneau du <?= e(date('d/m/Y H:i', strtotime($dateTime))) ?></p>
    <?php if (!$salles): ?>
      <div class="card"><p>Aucune salle n'est disponible à cet horaire.</p></div>
    <?php else: ?>
      <div class="table-wrap"><table>
        <thead><tr><th>Identifiant</th><th>Salle</th></tr></thead>
        <tbody>
        <?php foreach ($salles as $s): ?>
          <tr>
            <td><?= e($s['id_salle']) ?></td>
            <td>Salle <?= e($s['numero']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  <?php endif; ?>
  <?php require ROOT_PATH . '/includes/footer.php'; ?>
