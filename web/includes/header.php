<?php
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/functions.php';
    $pageTitle = $pageTitle ?? 'Healoo';

    // Thème clair / sombre : choisi avec le bouton du menu, mémorisé 1 an dans un cookie
    if (isset($_GET['theme'])) {
        $theme = $_GET['theme'] === 'sombre' ? 'sombre' : 'clair';
        setcookie('theme', $theme, time() + 365 * 24 * 3600, '/');
    } else {
        $theme = ($_COOKIE['theme'] ?? '') === 'sombre' ? 'sombre' : 'clair';
    }
    // Lien du bouton : même page, mêmes paramètres, thème inversé
    $lienTheme = $_GET;
    $lienTheme['theme'] = $theme === 'sombre' ? 'clair' : 'sombre';
    $lienTheme = '?' . http_build_query($lienTheme);
?>
    <!doctype html>
    <html lang="fr">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($pageTitle) ?> | Healoo</title>
      <link rel="icon" type="image/png" href="assets/favicon.png">
      <link rel="stylesheet" href="assets/style.css">
    </head>
    <body class="page-<?= e(basename($_SERVER['PHP_SELF'], '.php')) ?> theme-<?= $theme ?>">
    <header class="topbar">
      <a class="brand" href="index.php"><span class="logo">✚</span> Healoo</a>
      <nav>
        <a href="doctors.php">Médecins</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <?php if ($_SESSION['user']['role'] === 'patient'): ?>
            <a href="appointments.php">Mes rendez-vous</a>
            <a href="planning.php">Agenda des médecins</a>
            <a href="prescriptions.php">Mes ordonnances</a>
            <a href="payments.php">Mes paiements</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'praticien'): ?>
            <a href="doctor_appointments.php">Mes RDV</a>
            <a href="planning.php">Mon planning</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'administrateur'): ?>
            <a href="admin_staff.php">Personnels</a>
            <a href="admin_stats.php">Statistiques</a>
          <?php endif; ?>
          <?php if (in_array($_SESSION['user']['role'], ['administrateur', 'receptionniste'], true)): ?>
            <a href="planning.php">Planning du cabinet</a>
            <a href="salles.php">Salles libres</a>
          <?php endif; ?>
          <a class="nav-user" href="profil.php">
            <svg class="icone-user" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4.2"/><path d="M3.6 20.2C4.5 15.9 8 13.2 12 13.2s7.5 2.7 8.4 7a1 1 0 0 1-1 1.2H4.6a1 1 0 0 1-1-1.2z"/></svg>
            <?= e($_SESSION['user']['name']) ?>
          </a>
          <a href="logout.php">Déconnexion</a>
        <?php else: ?>
          <a href="login.php">Connexion</a>
          <a class="nav-cta" href="register.php">Créer un compte</a>
        <?php endif; ?>
        <a class="theme-toggle" href="<?= e($lienTheme) ?>" title="Changer de thème"><?= $theme === 'sombre' ? '☀️' : '🌙' ?></a>
      </nav>
    </header>
    <main class="container">
<?php show_flash(); ?>