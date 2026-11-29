<?php
    require_once __DIR__ . '/../../config.php';
    require_once ROOT_PATH . '/includes/functions.php';

    $q = trim($_GET['q'] ?? '');

    $stmt = $pdo->prepare("SELECT pr.id_praticien, p.nom, p.prenom, s.libelle AS specialite
                           FROM PRATICIEN pr
                           JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                           LEFT JOIN SPECIALITE s ON s.id_specialite = pr.id_specialite
                           WHERE p.nom ILIKE :q1 OR p.prenom ILIKE :q2 OR s.libelle ILIKE :q3
                           ORDER BY p.nom, p.prenom");
    $stmt->execute(['q1' => "%$q%", 'q2' => "%$q%", 'q3' => "%$q%"]);
    $doctors = $stmt->fetchAll();

    $pageTitle = 'Médecins';
    require ROOT_PATH . '/includes/header.php';
?>
  <h1>Rechercher un médecin</h1>
  <form class="search" method="get">
    <input name="q" placeholder="Nom ou spécialité" value="<?= e($q) ?>">
    <button class="button" type="submit">Rechercher</button>
  </form>
<?php if (!$doctors): ?><div class="card"><p>Aucun médecin trouvé.</p></div><?php endif; ?>
  <div class="grid two">
    <?php foreach ($doctors as $doctor): ?>
      <article class="card">
        <h2>Dr <?= e($doctor['prenom'] . ' ' . $doctor['nom']) ?></h2>
        <p><?= e($doctor['specialite'] ?? 'Spécialité non renseignée') ?></p>
        <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'patient'): ?>
          <a class="text-link" href="<?= url('book.php') ?>?doctor=<?= urlencode($doctor['id_praticien']) ?>">Prendre rendez-vous <?= icone_fleche('droite') ?></a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>