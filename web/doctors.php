<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    $q = trim($_GET['q'] ?? '');

    // Recherche « intelligente »
    // 1) on enlève les accents et les majuscules : "Médecine" -> "medecine"
    function sans_accents(string $texte): string {
        $texte = strtr($texte, [
            'à'=>'a','â'=>'a','ä'=>'a','é'=>'e','è'=>'e','ê'=>'e','ë'=>'e','î'=>'i','ï'=>'i',
            'ô'=>'o','ö'=>'o','ù'=>'u','û'=>'u','ü'=>'u','ç'=>'c','œ'=>'oe',
            'À'=>'a','Â'=>'a','Ä'=>'a','É'=>'e','È'=>'e','Ê'=>'e','Ë'=>'e','Î'=>'i','Ï'=>'i',
            'Ô'=>'o','Ö'=>'o','Ù'=>'u','Û'=>'u','Ü'=>'u','Ç'=>'c','Œ'=>'oe',
        ]);
        return strtolower($texte);
    }

    // 2) on garde la racine du mot, pour trouver les mots de la même famille :
    //    dermatologue / dermatologie -> "dermatolog", generaliste / generale -> "general",
    //    cardiologue -> "cardiolog", pediatre -> "pediatr"
    function racine(string $mot): string {
        $fins = ['logiste' => 'log', 'logue' => 'log', 'logie' => 'log',
                 'iatrie' => 'iatr', 'iatre' => 'iatr',
                 'iste' => '', 'ique' => '', 'ie' => '', 'es' => '', 'e' => '', 's' => ''];
        foreach ($fins as $fin => $remplacement) {
            if (str_ends_with($mot, $fin) && strlen($mot) - strlen($fin) >= 3) {
                return substr($mot, 0, -strlen($fin)) . $remplacement;
            }
        }
        return $mot;
    }

    // 3) quelques mots courants qui ne sont pas de la même famille
    $synonymes = ['coeur' => 'cardio', 'peau' => 'dermato', 'enfant' => 'pediatr',
                  'bebe' => 'pediatr', 'traitant' => 'general', 'famille' => 'general'];

    // 4) mots ignorés (ils ne disent rien sur le médecin recherché)
    $ignores = ['medecin', 'docteur', 'dr', 'doc', 'special', 'de', 'du', 'des',
                'la', 'le', 'les', 'en', 'un', 'une', 'pour'];

    $mots = [];
    foreach (preg_split('/[\s\-\'’]+/u', sans_accents($q), -1, PREG_SPLIT_NO_EMPTY) as $mot) {
        $mot = $synonymes[$mot] ?? racine($mot);
        if (!in_array($mot, $ignores, true)) {
            $mots[] = $mot;
        }
    }

    // 5) chaque mot doit se retrouver dans le nom, le prénom ou la spécialité
    //    (translate() enlève aussi les accents côté base de données)
    $sansAccentSql = fn(string $col) =>
        "translate(lower($col), 'àâäéèêëîïôöùûüç', 'aaaeeeeiioouuuc')";

    $sql = "SELECT pr.id_praticien, pr.n_rpps, p.nom, p.prenom, s.libelle AS specialite
            FROM PRATICIEN pr
            JOIN PERSONNE p ON p.id_personne = pr.id_praticien
            LEFT JOIN SPECIALITE s ON s.id_specialite = pr.id_specialite";
    $params = [];
    $conditions = [];
    foreach ($mots as $i => $mot) {
        $conditions[] = "(" . $sansAccentSql('p.nom') . " LIKE :m{$i}a"
                      . " OR " . $sansAccentSql('p.prenom') . " LIKE :m{$i}b"
                      . " OR " . $sansAccentSql("COALESCE(s.libelle, '')") . " LIKE :m{$i}c)";
        $params["m{$i}a"] = $params["m{$i}b"] = $params["m{$i}c"] = '%' . $mot . '%';
    }
    if ($conditions) {
        $sql .= " WHERE " . implode(' AND ', $conditions);
    }
    $sql .= " ORDER BY p.nom, p.prenom";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $doctors = $stmt->fetchAll();
    $pageTitle = 'Médecins';
    require 'includes/header.php';
?>
  <h1>Rechercher un médecin</h1>
  <form class="search" method="get">
    <input name="q" placeholder="Nom ou spécialité (ex. : dermatologue, généraliste…)" value="<?= e($q) ?>">
    <button class="button" type="submit">Rechercher</button>
  </form>
<?php if ($q !== ''): ?>
  <p class="muted"><?= count($doctors) ?> résultat(s) pour « <?= e($q) ?> » · <a href="doctors.php">voir tous les médecins</a></p>
<?php endif; ?>
<?php if (!$doctors): ?><div class="card"><p>Aucun médecin trouvé. Essayez un nom ou une spécialité (ex. : cardiologue, généraliste, dermato).</p></div><?php endif; ?>
  <div class="grid two">
    <?php foreach ($doctors as $doctor): ?>
      <article class="card">
        <p class="eyebrow">PRATICIEN</p>
        <h2>Dr <?= e($doctor['prenom'] . ' ' . $doctor['nom']) ?></h2>
        <p><?= e($doctor['specialite'] ?? 'Spécialité non renseignée') ?></p>
        <?php if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'patient'): ?>
          <a class="text-link" href="book.php?doctor=<?= urlencode($doctor['id_praticien']) ?>">Prendre rendez-vous <?= icone_fleche('droite') ?></a>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
<?php require 'includes/footer.php'; ?>