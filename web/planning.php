<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_role('patient', 'praticien', 'administrateur', 'receptionniste');

    $role = $_SESSION['user']['role'];

    // Semaine affichée : celle qui contient la date choisie (sinon aujourd'hui)
    $jour = $_GET['jour'] ?? date('Y-m-d');
    $d = DateTime::createFromFormat('Y-m-d', $jour);
    if (!$d || $d->format('Y-m-d') !== $jour) {
        $d = new DateTime('today');
    }
    $lundi = (clone $d)->modify('monday this week')->setTime(0, 0);
    $samedi = (clone $lundi)->modify('+5 days');

    // Un praticien ne voit que son planning ;
    // l'administrateur et la réceptionniste peuvent choisir un médecin (ou tous)
    if ($role === 'praticien') {
        $medecin = $_SESSION['user']['id_personne'];
    } else {
        $medecin = $_GET['medecin'] ?? '';
    }

    // Liste des médecins pour le menu déroulant
    $medecins = $pdo->query("SELECT pr.id_praticien, p.nom, p.prenom
                             FROM PRATICIEN pr
                             JOIN PERSONNE p ON p.id_personne = pr.id_praticien
                             ORDER BY p.nom")->fetchAll();

    // Rendez-vous de la semaine (du lundi au vendredi)
    $sql = "SELECT r.date_heure, r.statut,
                   pat.nom AS nom_patient, pat.prenom AS prenom_patient,
                   med.nom AS nom_medecin, s.numero AS salle
            FROM RENDEZ_VOUS r
            JOIN PERSONNE pat ON pat.id_personne = r.id_patient
            JOIN PERSONNE med ON med.id_personne = r.id_praticien
            LEFT JOIN SALLE s ON s.id_salle = r.id_salle
            WHERE r.date_heure >= :debut AND r.date_heure < :fin";
    $params = ['debut' => $lundi->format('Y-m-d'), 'fin' => $samedi->format('Y-m-d')];
    if ($medecin !== '') {
        $sql .= " AND r.id_praticien = :medecin";
        $params['medecin'] = $medecin;
    }
    $sql .= " ORDER BY r.date_heure";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // On range chaque rendez-vous dans sa case : [jour][créneau de 30 min]
    $cases = [];
    $nbRdv = 0;
    foreach ($stmt->fetchAll() as $r) {
        $t = strtotime($r['date_heure']);
        $minutes = (int) date('i', $t) < 30 ? '00' : '30';
        $cases[date('Y-m-d', $t)][date('H', $t) . ':' . $minutes][] = $r;
        if ($r['statut'] !== 'annule') $nbRdv++;
    }

    // Accueil : patients déjà arrivés sur la semaine affichée
    $arrives = [];
    if (in_array($role, ['administrateur', 'receptionniste'], true)) {
        $sqlArrives = "SELECT r.date_heure, pat.nom AS nom_patient, pat.prenom AS prenom_patient,
                              med.nom AS nom_medecin, s.numero AS salle
                       FROM RENDEZ_VOUS r
                       JOIN PERSONNE pat ON pat.id_personne = r.id_patient
                       JOIN PERSONNE med ON med.id_personne = r.id_praticien
                       LEFT JOIN SALLE s ON s.id_salle = r.id_salle
                       WHERE r.statut = 'arrive'
                         AND r.date_heure >= :debut AND r.date_heure < :fin";
        if ($medecin !== '') {
            $sqlArrives .= " AND r.id_praticien = :medecin";
        }
        $sqlArrives .= " ORDER BY r.date_heure";
        $stmtArrives = $pdo->prepare($sqlArrives);
        $stmtArrives->execute($params);
        $arrives = $stmtArrives->fetchAll();
    }

    // Créneaux affichés : de 8h à 18h, par demi-heure
    // Horaires d'ouverture du cabinet : 9h-12h et 14h-17h
    $creneaux = [];
    for ($h = 8; $h < 18; $h++) {
        $creneaux[] = sprintf('%02d:00', $h);
        $creneaux[] = sprintf('%02d:30', $h);
    }
    function est_ouvert(string $c): bool {
        return ($c >= '09:00' && $c < '12:00') || ($c >= '14:00' && $c < '17:00');
    }

    $joursNoms = ['Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi'];
    $libelles = ['confirme' => 'Confirmé', 'arrive' => 'Arrivé', 'honore' => 'Honoré', 'annule' => 'Annulé'];

    // Liens semaine précédente / suivante / aujourd'hui
    $suite = $medecin !== '' && $role !== 'praticien' ? '&medecin=' . urlencode($medecin) : '';
    $avant = (clone $lundi)->modify('-7 days')->format('Y-m-d');
    $apres = (clone $lundi)->modify('+7 days')->format('Y-m-d');
    $vendredi = (clone $lundi)->modify('+4 days');

    $pageTitle = $role === 'praticien' ? 'Mon planning'
               : ($role === 'patient' ? 'Agenda des médecins' : 'Planning du cabinet');
    require 'includes/header.php';
?>
<h1><?= e($pageTitle) ?></h1>

<form method="get" class="search">
  <input type="date" name="jour" value="<?= e($d->format('Y-m-d')) ?>">
  <?php if ($role !== 'praticien'): ?>
    <select name="medecin">
      <option value="">Tous les médecins</option>
      <?php foreach ($medecins as $m): ?>
        <option value="<?= e($m['id_praticien']) ?>" <?= $m['id_praticien'] === $medecin ? 'selected' : '' ?>>
          Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?>
        </option>
      <?php endforeach; ?>
    </select>
  <?php endif; ?>
  <button class="button" type="submit">Afficher</button>
</form>

<?php if (in_array($role, ['administrateur', 'receptionniste'], true)): ?>
<section class="card">
  <h2>Patients arrivés cette semaine</h2>
  <?php if (!$arrives): ?>
    <p class="muted">Aucun patient arrivé sur cette semaine.</p>
  <?php else: ?>
  <div class="table-wrap"><table>
    <thead><tr><th>Heure</th><th>Patient</th><th>Médecin</th><th>Salle</th></tr></thead>
    <tbody>
    <?php foreach ($arrives as $a): ?>
      <tr>
        <td><?= e(date('d/m/Y H:i', strtotime($a['date_heure']))) ?></td>
        <td><?= e($a['prenom_patient'] . ' ' . $a['nom_patient']) ?></td>
        <td>Dr <?= e($a['nom_medecin']) ?></td>
        <td><?= e($a['salle'] ?? 'Non renseignée') ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</section>
<?php endif; ?>

<div class="cal-nav">
  <a class="button secondary" href="?jour=<?= e($avant . $suite) ?>"><?= icone_fleche('gauche') ?> Semaine précédente</a>
  <div class="cal-titre">
    Semaine du <?= e($lundi->format('d/m')) ?> au <?= e($vendredi->format('d/m/Y')) ?>
    <span><?= $nbRdv ?> rendez-vous</span>
  </div>
  <a class="button secondary" href="?jour=<?= e($apres . $suite) ?>">Semaine suivante <?= icone_fleche('droite') ?></a>
</div>

<div class="cal-legende">
  <span class="badge badge-confirme">Confirmé</span>
  <span class="badge badge-arrive">Arrivé</span>
  <span class="badge badge-honore">Honoré</span>
  <span class="badge badge-annule">Annulé</span>
  <span class="cal-libre-ex">Libre</span>
  <span class="cal-ferme-ex">Fermé</span>
</div>

<div class="table-wrap">
  <table class="calendrier">
    <thead>
      <tr>
        <th class="cal-heure"></th>
        <?php for ($i = 0; $i < 5; $i++):
              $date = (clone $lundi)->modify("+$i days"); ?>
          <th class="<?= $date->format('Y-m-d') === date('Y-m-d') ? 'cal-aujourdhui' : '' ?>">
            <?= e($joursNoms[$i]) ?><br><small><?= e($date->format('d/m')) ?></small>
          </th>
        <?php endfor; ?>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($creneaux as $c): ?>
      <tr>
        <td class="cal-heure"><?= e($c) ?></td>
        <?php for ($i = 0; $i < 5; $i++):
              $date = (clone $lundi)->modify("+$i days")->format('Y-m-d');
              $rdvs = $cases[$date][$c] ?? [];
              $classe = est_ouvert($c) ? 'cal-libre' : 'cal-ferme'; ?>
          <td class="<?= $classe ?>">
            <?php foreach ($rdvs as $r): ?>
              <div class="cal-rdv cal-<?= e($r['statut']) ?>"
                   title="<?= e($libelles[$r['statut']] . ' · ' . date('H:i', strtotime($r['date_heure']))) ?>">
                <strong><?= e(date('H:i', strtotime($r['date_heure']))) ?></strong>
                <?php if ($role === 'patient'): ?>Rendez-vous<?php else: ?><?= e($r['prenom_patient'] . ' ' . $r['nom_patient']) ?><?php endif; ?>
                <small>
                  <?php if ($medecin === ''): ?>Dr <?= e($r['nom_medecin']) ?> · <?php endif; ?>
                  Salle <?= e($r['salle'] ?? 'Non renseignée') ?>
                </small>
              </div>
            <?php endforeach; ?>
          </td>
        <?php endfor; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require 'includes/footer.php'; ?>