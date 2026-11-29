<?php
  require_once __DIR__ . '/config.php';
  require_once ROOT_PATH . '/includes/functions.php';
  $pageTitle = 'Accueil';
  require ROOT_PATH . '/includes/header.php';
?>
    <section class="hero">
      <h1>Bienvenue au cabinet médical</h1>
      <p>Choisissez un médecin et prenez rendez-vous.</p>
      <div class="actions">
        <a class="button" href="<?= url('doctors.php') ?>">Voir les médecins</a>
        <?php if (empty($_SESSION['user'])): ?>
          <a class="button secondary" href="<?= url('register.php') ?>">Créer un compte</a>
        <?php elseif ($_SESSION['user']['role'] === 'patient'): ?>
          <a class="button secondary" href="<?= url('appointments.php') ?>">Mes rendez-vous</a>
        <?php endif; ?>
      </div>
    </section>
    <section class="grid three">
      <article class="card"><h2>Rechercher</h2><p>Découvrez les praticiens et leurs spécialités.</p></article>
      <article class="card"><h2>Réserver</h2><p>Demandez un créneau auprès d'un médecin.</p></article>
      <article class="card"><h2>Suivre</h2><p>Consultez l'historique de vos rendez-vous.</p></article>
    </section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
