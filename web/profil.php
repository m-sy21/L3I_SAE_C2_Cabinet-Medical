<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_login();

    $id   = $_SESSION['user']['id_personne'];
    $role = $_SESSION['user']['role'];

    // ---------- Traitement des formulaires ----------
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';

        // 1) Modifier le téléphone
        if ($action === 'telephone') {
            $tel = str_replace([' ', '.', '-'], '', $_POST['telephone'] ?? '');
            if (!preg_match('/^(\+33|0)[1-9][0-9]{8}$/', $tel)) {
                flash('Numéro de téléphone invalide (exemple : 06 12 34 56 78).', 'error');
            } else {
                $stmt = $pdo->prepare("UPDATE PERSONNE SET telephone = :tel WHERE id_personne = :id");
                $stmt->execute(['tel' => $tel, 'id' => $id]);
                flash('Téléphone mis à jour.');
            }
        }

        // 2) Changer le mot de passe
        if ($action === 'motdepasse') {
            $ancien  = $_POST['ancien'] ?? '';
            $nouveau = $_POST['nouveau'] ?? '';
            $confirm = $_POST['confirmation'] ?? '';

            $stmt = $pdo->prepare("SELECT mot_de_passe FROM PERSONNE WHERE id_personne = :id");
            $stmt->execute(['id' => $id]);
            $hash = $stmt->fetchColumn();

            if (!password_verify($ancien, $hash)) {
                flash('Ancien mot de passe incorrect.', 'error');
            } elseif (strlen($nouveau) < 8) {
                flash('Le nouveau mot de passe doit contenir au moins 8 caractères.', 'error');
            } elseif ($nouveau !== $confirm) {
                flash('Les deux nouveaux mots de passe ne sont pas identiques.', 'error');
            } else {
                // le mot de passe est stocké haché (bcrypt), jamais en clair
                $stmt = $pdo->prepare("UPDATE PERSONNE SET mot_de_passe = :mdp WHERE id_personne = :id");
                $stmt->execute(['mdp' => password_hash($nouveau, PASSWORD_DEFAULT), 'id' => $id]);
                flash('Mot de passe modifié.');
            }
        }

        header('Location: profil.php');
        exit;
    }

    // ---------- Informations de la personne ----------
    $stmt = $pdo->prepare("SELECT p.nom, p.prenom, p.date_naissance, p.telephone, p.login, p.role,
                                  pa.numero_secu, pr.n_rpps, s.libelle AS specialite, re.poste_accueil
                           FROM PERSONNE p
                           LEFT JOIN PATIENT pa        ON pa.id_patient = p.id_personne
                           LEFT JOIN PRATICIEN pr      ON pr.id_praticien = p.id_personne
                           LEFT JOIN SPECIALITE s      ON s.id_specialite = pr.id_specialite
                           LEFT JOIN RECEPTIONNISTE re ON re.id_receptionniste = p.id_personne
                           WHERE p.id_personne = :id");
    $stmt->execute(['id' => $id]);
    $moi = $stmt->fetch();

    $roles = ['patient' => 'Patient', 'praticien' => 'Praticien',
              'receptionniste' => 'Réceptionniste', 'administrateur' => 'Administrateur'];

    // ---------- Raccourcis (avec quelques chiffres) ----------
    $raccourcis = [];

    if ($role === 'patient') {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM RENDEZ_VOUS
                               WHERE id_patient = :id AND statut IN ('confirme', 'arrive')
                               AND date_heure > CURRENT_TIMESTAMP");
        $stmt->execute(['id' => $id]);
        $raccourcis[] = ['appointments.php', 'Mes rendez-vous', $stmt->fetchColumn(), 'à venir'];

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM ORDONNANCE o
                               JOIN CONSULTATION c ON c.id_consultation = o.id_consultation
                               JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                               WHERE r.id_patient = :id");
        $stmt->execute(['id' => $id]);
        $raccourcis[] = ['prescriptions.php', 'Mes ordonnances', $stmt->fetchColumn(), 'ordonnance(s)'];

        $stmt = $pdo->prepare("SELECT COALESCE(SUM(f.montant), 0) FROM FACTURE f
                               JOIN CONSULTATION c ON c.id_consultation = f.id_consultation
                               JOIN RENDEZ_VOUS r ON r.id_rdv = c.id_rdv
                               WHERE r.id_patient = :id");
        $stmt->execute(['id' => $id]);
        $raccourcis[] = ['payments.php', 'Mes paiements',
                         number_format((float) $stmt->fetchColumn(), 2, ',', ' ') . ' €', 'payés au total'];
    } else {
        // Personnel : rendez-vous du jour (les siens pour un praticien, tout le cabinet sinon)
        $sql = "SELECT COUNT(*) FROM RENDEZ_VOUS
                WHERE date_heure::date = CURRENT_DATE AND statut <> 'annule'";
        $params = [];
        if ($role === 'praticien') {
            $sql .= " AND id_praticien = :id";
            $params['id'] = $id;
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $raccourcis[] = ['planning.php', $role === 'praticien' ? 'Mon planning' : 'Planning du cabinet',
                         $stmt->fetchColumn(), "rendez-vous aujourd'hui"];

        if ($role === 'administrateur') {
            $nb = $pdo->query("SELECT COUNT(*) FROM PERSONNE
                               WHERE role IN ('praticien', 'receptionniste', 'administrateur')")->fetchColumn();
            $raccourcis[] = ['admin_staff.php', 'Personnels', $nb, 'comptes du personnel'];
        }
        $raccourcis[] = ['doctors.php', 'Médecins', '', 'voir la liste des médecins'];
    }

    // Initiales (1re lettre du prénom et du nom ; le /u gère les lettres accentuées)
    preg_match('/^./u', $moi['prenom'], $p1);
    preg_match('/^./u', $moi['nom'], $n1);
    $initiales = ($p1[0] ?? '') . ($n1[0] ?? '');

    $pageTitle = 'Mon profil';
    require 'includes/header.php';
?>
<div class="profil-tete">
  <div class="avatar"><?= e($initiales) ?></div>
  <div>
    <h1><?= e($moi['prenom'] . ' ' . $moi['nom']) ?></h1>
    <span class="badge badge-confirme"><?= e($roles[$moi['role']] ?? $moi['role']) ?></span>
  </div>
</div>

<div class="grid three raccourcis">
  <?php foreach ($raccourcis as [$lien, $titre, $chiffre, $texte]): ?>
    <a class="card raccourci" href="<?= e($lien) ?>">
      <span class="eyebrow"><?= e($titre) ?></span>
      <?php if ($chiffre !== ''): ?><strong><?= e((string) $chiffre) ?></strong><?php endif; ?>
      <span class="muted"><?= e($texte) ?> →</span>
    </a>
  <?php endforeach; ?>
</div>

<div class="grid two profil-grille">
  <div class="card">
    <h2>Mes informations</h2>
    <dl class="infos">
      <dt>Nom</dt><dd><?= e($moi['nom']) ?></dd>
      <dt>Prénom</dt><dd><?= e($moi['prenom']) ?></dd>
      <dt>Date de naissance</dt><dd><?= e(date('d/m/Y', strtotime($moi['date_naissance']))) ?></dd>
      <dt>Login (e-mail)</dt><dd><?= e($moi['login']) ?></dd>
      <dt>Téléphone</dt><dd><?= e($moi['telephone'] ?? '—') ?></dd>
      <?php if ($moi['numero_secu']): ?>
        <dt>N° de sécurité sociale</dt><dd><?= e($moi['numero_secu']) ?></dd>
      <?php endif; ?>
      <?php if ($moi['n_rpps']): ?>
        <dt>N° RPPS</dt><dd><?= e($moi['n_rpps']) ?></dd>
        <dt>Spécialité</dt><dd><?= e($moi['specialite'] ?? '—') ?></dd>
      <?php endif; ?>
      <?php if ($moi['poste_accueil']): ?>
        <dt>Poste d'accueil</dt><dd><?= e($moi['poste_accueil']) ?></dd>
      <?php endif; ?>
    </dl>
  </div>

  <div>
    <div class="card">
      <h2>Modifier mon téléphone</h2>
      <form method="post" class="form-simple">
        <input type="hidden" name="action" value="telephone">
        <label>Nouveau numéro
          <input type="tel" name="telephone" value="<?= e($moi['telephone'] ?? '') ?>" required>
        </label>
        <button class="button" type="submit">Enregistrer</button>
      </form>
    </div>

    <div class="card" style="margin-top:18px">
      <h2>Changer mon mot de passe</h2>
      <form method="post" class="form-simple">
        <input type="hidden" name="action" value="motdepasse">
        <label>Ancien mot de passe <input type="password" name="ancien" required></label>
        <label>Nouveau mot de passe <input type="password" name="nouveau" minlength="8" required></label>
        <label>Confirmer le nouveau <input type="password" name="confirmation" minlength="8" required></label>
        <button class="button" type="submit">Changer le mot de passe</button>
      </form>
    </div>
  </div>
</div>

<?php require 'includes/footer.php'; ?>