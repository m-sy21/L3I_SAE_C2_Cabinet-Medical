<?php
    require_once 'config.php';
    require_once 'includes/functions.php';

    $error = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $telephone = trim($_POST['telephone'] ?? '');
        $date = $_POST['date_naissance'] ?? '';
        $password = $_POST['password'] ?? '';

        if (!$nom || !$prenom || !filter_var($email, FILTER_VALIDATE_EMAIL) || !$date || strlen($password) < 8) {
            $error = 'Remplissez tous les champs. Le mot de passe doit contenir au moins 8 caractères.';
        } else {
            try {
                $check = $pdo->prepare('SELECT 1 FROM UTILISATEUR WHERE login = :login');
                $check->execute(['login' => $email]);
                if ($check->fetch()) {
                    $error = 'Cette adresse e-mail possède déjà un compte.';
                } else {
                    $pdo->beginTransaction();
                    $personId = make_id('PER', 7);
                    $userId = make_id('UTI', 7);
                    $stmt = $pdo->prepare('INSERT INTO PERSONNE
                        (id_personne, nom, prenom, date_naissance, email, telephone)
                        VALUES (:id, :nom, :prenom, :date, :email, :tel)');
                    $stmt->execute(['id'=>$personId, 'nom'=>$nom, 'prenom'=>$prenom,
                        'date'=>$date, 'email'=>$email, 'tel'=>$telephone ?: null]);

                    $pdo->prepare('INSERT INTO PATIENT (id_patient) VALUES (:id)')
                        ->execute(['id'=>$personId]);

                    $stmt = $pdo->prepare('INSERT INTO UTILISATEUR
                        (id_utilisateur, login, mot_de_passe, role, id_personne)
                        VALUES (:uid, :login, :password, :role, :person)');
                    $stmt->execute([
                        'uid'=>$userId, 'login'=>$email,
                        'password'=>password_hash($password, PASSWORD_DEFAULT),
                        'role'=>'patient', 'person'=>$personId
                    ]);
                    $pdo->commit();
                    flash('Votre compte a été créé. Vous pouvez maintenant vous connecter.');
                    header('Location: login.php');
                    exit;
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $error = 'Impossible de créer le compte. Vérifiez la base de données. ' . $e->getMessage();
            }
        }
    }
    $pageTitle = 'Créer un compte';
    require 'includes/header.php';
?>
<section class="form-card">
    <h1>Créer un compte patient</h1>
    <p>Utilisez votre adresse e-mail pour vous connecter.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
    <label>Nom<input name="nom" required value="<?= e($_POST['nom'] ?? '') ?>"></label>
    <label>Prénom<input name="prenom" required value="<?= e($_POST['prenom'] ?? '') ?>"></label>
    <label>Adresse e-mail<input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>"></label>
    <label>Téléphone<input name="telephone" value="<?= e($_POST['telephone'] ?? '') ?>"></label>
    <label>Date de naissance<input type="date" name="date_naissance" required value="<?= e($_POST['date_naissance'] ?? '') ?>"></label>
    <label>Mot de passe (8 caractères minimum)<input type="password" name="password" minlength="8" required></label>
    <button class="button" type="submit">Créer mon compte</button>
    </form>
</section>
<?php require 'includes/footer.php'; ?>
