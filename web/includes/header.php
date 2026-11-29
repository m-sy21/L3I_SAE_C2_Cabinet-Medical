<?php
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/functions.php';
    $pageTitle = $pageTitle ?? 'Healoo';

    // thème clair / sombre (cookie 1 an)
    if (isset($_GET['theme'])) {
        $theme = $_GET['theme'] === 'sombre' ? 'sombre' : 'clair';
        setcookie('theme', $theme, time() + 365 * 24 * 3600, '/');
    } else {
        $theme = ($_COOKIE['theme'] ?? '') === 'sombre' ? 'sombre' : 'clair';
    }
    $lienTheme = $_GET;
    $lienTheme['theme'] = $theme === 'sombre' ? 'clair' : 'sombre';
    $lienTheme = '?' . http_build_query($lienTheme);

    ob_start();
?>
        <a href="<?= url('doctors.php') ?>">Médecins</a>
        <?php if (!empty($_SESSION['user'])): ?>
          <?php if ($_SESSION['user']['role'] === 'patient'): ?>
            <a href="<?= url('appointments.php') ?>">Mes rendez-vous</a>
            <a href="<?= url('planning.php') ?>">Agenda des médecins</a>
            <a href="<?= url('prescriptions.php') ?>">Mes ordonnances</a>
            <a href="<?= url('payments.php') ?>">Mes paiements</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'praticien'): ?>
            <a href="<?= url('doctor_appointments.php') ?>">Mes RDV</a>
            <a href="<?= url('planning.php') ?>">Mon planning</a>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] === 'administrateur'): ?>
            <a href="<?= url('admin_staff.php') ?>">Personnels</a>
            <a href="<?= url('admin_stats.php') ?>">Statistiques</a>
          <?php endif; ?>
          <?php if (in_array($_SESSION['user']['role'], ['administrateur', 'receptionniste'], true)): ?>
            <a href="<?= url('planning.php') ?>">Planning du cabinet</a>
            <a href="<?= url('salles.php') ?>">Salles libres</a>
          <?php endif; ?>
          <a class="nav-user" href="<?= url('profil.php') ?>">
            <svg class="icone-user" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4.2"/><path d="M3.6 20.2C4.5 15.9 8 13.2 12 13.2s7.5 2.7 8.4 7a1 1 0 0 1-1 1.2H4.6a1 1 0 0 1-1-1.2z"/></svg>
            <?= e($_SESSION['user']['name']) ?>
          </a>
          <a href="<?= url('logout.php') ?>">Déconnexion</a>
        <?php else: ?>
          <a href="<?= url('login.php') ?>">Connexion</a>
          <a class="nav-cta" href="<?= url('register.php') ?>">Créer un compte</a>
        <?php endif; ?>
<?php
    $liensNav = ob_get_clean();
    ob_start();
?>
        <a class="theme-toggle" href="<?= e($lienTheme) ?>" title="Changer de thème" aria-label="Changer de thème">
          <?php if ($theme === 'sombre'): ?>
            <svg class="icone icone-trait" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          <?php else: ?>
            <svg class="icone icone-trait" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 14.5A8.5 8.5 0 0 1 9.5 4a8.5 8.5 0 1 0 10.5 10.5z"/></svg>
          <?php endif; ?>
        </a>
<?php
    $boutonTheme = ob_get_clean();
?>
    <!doctype html>
    <html lang="fr">
    <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <title><?= e($pageTitle) ?> | Healoo</title>
      <link rel="icon" type="image/png" href="<?= url('assets/favicon.png') ?>">
      <link rel="stylesheet" href="<?= url('assets/style.css') ?>">
    </head>
    <body class="page-<?= e(basename($_SERVER['PHP_SELF'], '.php')) ?> theme-<?= $theme ?>">
    <header class="topbar">
      <a class="brand" href="<?= url('index.php') ?>">
        <span class="logo"><svg class="icone icone-plein" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 3h6v6h6v6h-6v6H9v-6H3V9h6V3z"/></svg></span> Healoo
      </a>
      <nav class="nav-desktop" aria-label="Navigation principale"><?= $liensNav ?><?= $boutonTheme ?></nav>
      <div class="topbar-actions">
        <?= $boutonTheme ?>
        <details class="menu-mobile">
          <summary><span class="sr-only">Menu</span>
            <svg class="icone icone-trait icone-menu" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
            <svg class="icone icone-trait icone-fermer" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
          </summary>
          <nav aria-label="Navigation mobile"><?= $liensNav ?></nav>
        </details>
      </div>
    </header>
    <main class="container">
<?php show_flash(); ?>
