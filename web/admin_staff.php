<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    require_login();
    if ($_SESSION['user']['role'] !== 'administrateur') {
        http_response_code(403); exit('Accès réservé à l’administrateur.');
    }
    $error = '';
    $specialites = $pdo->query('SELECT id_specialite, libelle FROM SPECIALITE ORDER BY libelle')->fetchAll();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $date = $_POST['date_naissance'] ?? '';
        $telephone = trim($_POST['telephone'] ?? '');
        $role = $_POST['role'] ?? '';
        $login = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';
        $rpps = trim($_POST['n_rpps'] ?? '');
        $specialite = $_POST['id_specialite'] ?? null;
        $poste_accueil = $_POST['poste_accueil'] ?? null;

        if (!$nom || !$prenom || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$date ||
            strlen($password) < 8 || !in_array($role, ['receptionniste', 'administrateur', 'praticien'], true)) {
            $error = 'Vérifiez les champs et le mot de passe (8 caractères minimum).';
        } elseif ($role === 'praticien' && (!$rpps || !$specialite)) {
            $error = 'Pour un praticien, le numéro RPPS et la spécialité sont obligatoires.';
        } else {
            try {
                $pdo->beginTransaction();
                $personId = make_id('PER', 7);
                $stmt = $pdo->prepare('INSERT INTO PERSONNE
                    (id_personne, nom, prenom, date_naissance, email, telephone,login, mot_de_passe,role)
                    VALUES (:id,:nom,:prenom,:date,:email,:tel,:pwd,:role)');
                $stmt->execute(['id'=>$personId,'nom'=>$nom,'prenom'=>$prenom,'date'=>$date,
                    'email'=>$email,'tel'=>$telephone ?: null,'login'=>$email,
                    'pwd'=>password_hash($password, PASSWORD_DEFAULT),'role'=>$role]);

                if ($role === 'praticien') {
                    $stmt = $pdo->prepare('INSERT INTO PRATICIEN (id_praticien,n_rpps,id_specialite)
                        VALUES (:id,:rpps,:spec)');
                    $stmt->execute(['id'=>$personId,'rpps'=>$rpps,'spec'=>$specialite]);
                }

                if ($role === 'receptionniste') {
                    $stmt = $pdo->prepare('INSERT INTO RECEPTIONNISTE (id_receptionniste,poste_accueil)
                        VALUES (:id,:poste)');
                    $stmt->execute(['id'=>$personId,'poste'=>$poste_accueil]);
                }

                $pdo->commit();
                flash('Membre du personnel enregistré.');
                header('Location: admin_staff.php'); exit;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Enregistrement impossible : ' . $e->getMessage();
            }
        }
    }
    $pageTitle = 'Enregistrer le personnel';
    require 'includes/header.php';
?>
    <section class="form-card wide">
    <h1>Enregistrer un membre du personnel</h1>
    <p>Fonctionnalité réservée à l'administrateur.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
    <div class="grid two">
        <label>Nom<input name="nom" required></label>
        <label>Prénom<input name="prenom" required></label>
        <label>E-mail<input type="email" name="email" required></label>
        <label>Téléphone<input name="telephone"></label>
        <label>Date de naissance<input type="date" name="date_naissance" required></label>
        <label>Mot de passe<input type="password" name="password" minlength="8" required></label>
        <label>Rôle<select name="role" required>
        <option value="receptionniste">Réceptionniste</option>
        <option value="administrateur">Administrateur</option>
        <option value="praticien">Praticien</option>
        </select></label>
        <label>Role à l'accueil(si receptionniste)<input name="poste_accueil"></label>
        <label>Numéro RPPS (si praticien)<input name="n_rpps"></label>
        <label>Spécialité (si praticien)<select name="id_specialite">
        <option value="">Choisir</option>
        <?php foreach ($specialites as $s): ?><option value="<?= e($s['id_specialite']) ?>"><?= e($s['libelle']) ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <button class="button" type="submit">Enregistrer</button>
    </form>
    </section>
<?php require 'includes/footer.php'; ?>
