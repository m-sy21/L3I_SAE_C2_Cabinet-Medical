<?php
  require_once 'config.php';
  require_once 'includes/functions.php';
  $pageTitle = 'Accueil';
  require 'includes/header.php';
?>
    <section class="hero">
      <svg class="hero-icone" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z"/></svg>
      <p class="eyebrow">VOTRE ESPACE PATIENT</p>
      <h1>Bienvenue au Cabinet Médical</h1>
      <p>Consultez les médecins, prenez rendez-vous et retrouvez vos rendez-vous au même endroit.</p>
      <div class="actions">
        <a class="button" href="doctors.php">Voir les médecins</a>
        <?php if (empty($_SESSION['user'])): ?>
          <a class="button secondary" href="register.php">Créer un compte</a>
        <?php elseif ($_SESSION['user']['role'] === 'patient'): ?>
          <a class="button secondary" href="appointments.php">Mes rendez-vous</a>
        <?php endif; ?>
      </div>
    </section>
    <section class="grid three">
      <article class="card"><h2>Rechercher</h2><p>Découvrez les praticiens et leurs spécialités.</p></article>
      <article class="card"><h2>Réserver</h2><p>Demandez un créneau auprès d'un médecin.</p></article>
      <article class="card"><h2>Suivre</h2><p>Consultez l'historique de vos rendez-vous.</p></article>
    </section>
<?php require 'includes/footer.php'; ?>
