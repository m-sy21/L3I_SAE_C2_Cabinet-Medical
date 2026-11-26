<?php
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/functions.php';
    $pageTitle = $pageTitle ?? 'Healoo';
?>
    <!doctype html>
    <html lang="fr">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($pageTitle) ?> | Healoo</title>
      <link rel="stylesheet" href="assets/style.css">
    </head>
    <body>
    <header class="topbar">
      <a class="brand" href="index.php">Healoo</a>
      <nav>
        <a href="doctors.php">Médecins</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <?php if ($_SESSION['user']['role'] === 'patient'): ?>
            <a href="appointments.php">Mes rendez-vous</a>
            <a href="prescriptions.php">Mes ordonnances</a>
            <a href="payments.php">Mes paiements</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'praticien'): ?>
            <a href="doctor_appointments.php">Mes RDV</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'administrateur'): ?>
            <a href="admin_staff.php">Personnels</a>
          <?php endif; ?>
          <span class="nav-user"><?= e($_SESSION['user']['name']) ?></span>
          <a href="logout.php">Déconnexion</a>
        <?php else: ?>
          <a href="login.php">Connexion</a>
          <a class="nav-cta" href="register.php">Créer un compte</a>
        <?php endif; ?>
      </nav>
    </header>
    <main class="container">
<?php show_flash(); ?>