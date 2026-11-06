<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    $q = trim($_GET['q'] ?? '');
    $sql = "SELECT pr.id_praticien, pr.n_rpps, p.nom, p.prenom, s.libelle AS specialite
            FROM PRATICIEN pr
            JOIN PERSONNE p ON p.id_personne = pr.id_praticien
            LEFT JOIN SPECIALITE s ON s.id_specialite = pr.id_specialite";
    $params = [];
    if ($q !== '') {
        $sql .= " WHERE p.nom ILIKE :q OR p.prenom ILIKE :q OR s.libelle ILIKE :q";
        $params['q'] = '%' . $q . '%';
    }
    $sql .= " ORDER BY p.nom, p.prenom";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();
    $pageTitle = 'Médecins';
    require 'includes/header.php';
?>
  <h1>Rechercher un médecin</h1>
  <form class="search" method="get">
    <input name="q" placeholder="Nom ou spécialité" value="<?= e($q) ?>">
    <button class="button" type="submit">Rechercher</button>
  </form>
<?php if (!$doctors): ?><p>Aucun médecin trouvé.</p><?php endif; ?>
  <div class="grid two">
    <?php foreach ($doctors as $doctor): ?>
      <article class="card">
        <p class="eyebrow">PRATICIEN</p>
        <h2>Dr <?= e($doctor['prenom'] . ' ' . $doctor['nom']) ?></h2>
        <p><?= e($doctor['specialite'] ?? 'Spécialité non renseignée') ?></p>
        <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'patient'): ?>
          <a class="text-link" href="book.php?doctor=<?= urlencode($doctor['id_praticien']) ?>">Prendre rendez-vous →</a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php require 'includes/footer.php'; ?>
