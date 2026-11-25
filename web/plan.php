<?php
/**
 * @file plan.php
 * @brief Plan du site : liste de toutes les pages, regroupées par type d'utilisateur
 *
 * @author Ines LAIFAOUI
 * @author Tianantenaina RAHARIMANANA
 * @author Meriem SIMYA
 * @version 1.0
 * @date 2026
 * @copyright L3 Informatique, CY Cergy Paris Université
 */
    require_once 'config.php';
    require_once 'includes/functions.php';
    $pageTitle = 'Plan du site';
    $pageDesc = 'Plan du site Healoo : toutes les pages accessibles aux visiteurs, aux patients et à l\'administrateur.';
    require 'includes/header.php';
?>
  <h1>Plan du site</h1>
  <p>Retrouvez ici toutes les pages de Healoo, classées selon qui peut y accéder.</p>
  <div class="grid three">
    <article class="card">
      <p class="eyebrow">VISITEUR</p>
      <h2>Pages publiques</h2>
      <ul class="plan-list">
        <li><a class="text-link" href="index.php">Accueil</a></li>
        <li><a class="text-link" href="doctors.php">Rechercher un médecin</a></li>
        <li><a class="text-link" href="login.php">Connexion</a></li>
        <li><a class="text-link" href="register.php">Créer un compte patient</a></li>
        <li><a class="text-link" href="plan.php">Plan du site</a></li>
      </ul>
    </article>
    <article class="card">
      <p class="eyebrow">PATIENT</p>
      <h2>Espace patient</h2>
      <p class="muted">Connexion requise.</p>
      <ul class="plan-list">
        <li><a class="text-link" href="appointments.php">Mes rendez-vous</a></li>
        <li>Prendre un rendez-vous <span class="muted">(depuis la fiche d'un médecin)</span></li>
        <li>Annuler un rendez-vous <span class="muted">(depuis Mes rendez-vous)</span></li>
        <li><a class="text-link" href="logout.php">Déconnexion</a></li>
      </ul>
    </article>
    <article class="card">
      <p class="eyebrow">ADMINISTRATEUR</p>
      <h2>Administration</h2>
      <p class="muted">Connexion requise, compte administrateur.</p>
      <ul class="plan-list">
        <li><a class="text-link" href="admin_staff.php">Enregistrer un membre du personnel</a></li>
        <li><a class="text-link" href="logout.php">Déconnexion</a></li>
      </ul>
    </article>
  </div>
<?php require 'includes/footer.php'; ?>
