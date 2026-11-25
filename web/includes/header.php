<?php
/**
 * @file header.php
 * @brief En-tête HTML commun : head, bandeau du site et navigation
 *
 * Inclus au début de chaque page. Attend $pageTitle (facultatif) et
 * $pageDesc (facultatif) définis par la page appelante.
 *
 * @author Ines LAIFAOUI
 * @author Tianantenaina RAHARIMANANA
 * @author Meriem SIMYA
 * @version 1.0
 * @date 2026
 * @copyright L3 Informatique, CY Cergy Paris Université
 */
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/functions.php';
    $pageTitle = $pageTitle ?? 'Healoo';
    $pageDesc = $pageDesc ?? 'Healoo : consultez les médecins du cabinet, prenez et suivez vos rendez-vous en ligne.';
    $pageActif = basename($_SERVER['SCRIPT_NAME']);
?>
    <!doctype html>
    <html lang="fr" data-theme="light">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($pageTitle) ?> | Healoo</title>
      <meta name="description" content="<?= e($pageDesc) ?>">
      <meta name="theme-color" content="#0f3350">
      <link rel="icon" href="assets/favicon.ico" sizes="any">
      <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
      <script src="assets/theme.js"></script>
      <link rel="stylesheet" href="assets/style.css">
    </head>
    <body id="top">
    <a class="skip-link" href="#main-content">Aller au contenu principal</a>
    <header class="topbar">
      <a class="brand" href="index.php" aria-label="Healoo, accueil">
        <img class="brand-icon" src="assets/favicon.svg" alt="" width="30" height="30">
        <span>Healoo</span>
      </a>
      <nav aria-label="Navigation principale">
        <a href="doctors.php"<?= $pageActif === 'doctors.php' ? ' aria-current="page"' : '' ?>>Médecins</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <?php if ($_SESSION['user']['role'] === 'patient'): ?>
            <a href="appointments.php"<?= $pageActif === 'appointments.php' ? ' aria-current="page"' : '' ?>>Mes rendez-vous</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'administrateur'): ?>
            <a href="admin_staff.php"<?= $pageActif === 'admin_staff.php' ? ' aria-current="page"' : '' ?>>Personnels</a>
          <?php endif; ?>
          <span class="nav-user"><?= e($_SESSION['user']['name']) ?></span>
          <a href="logout.php">Déconnexion</a>
        <?php else: ?>
          <a href="login.php"<?= $pageActif === 'login.php' ? ' aria-current="page"' : '' ?>>Connexion</a>
          <a class="nav-cta" href="register.php"<?= $pageActif === 'register.php' ? ' aria-current="page"' : '' ?>>Créer un compte</a>
        <?php endif; ?>
        <button type="button" class="theme-toggle" id="theme-toggle" aria-pressed="false">&#9790; Mode sombre</button>
      </nav>
    </header>
    <main class="container" id="main-content">
<?php show_flash(); ?>
