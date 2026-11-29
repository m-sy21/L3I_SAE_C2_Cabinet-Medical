<?php
    require_once __DIR__ . '/../../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $login = strtolower(trim($_POST['login'] ?? ''));
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare('SELECT id_personne, login, mot_de_passe, role, nom, prenom FROM PERSONNE WHERE login = :login');
        $stmt->execute(['login'=>$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_personne'=>$user['id_personne'],
                'role'=>$user['role'],
                'name'=>$user['prenom'] . ' ' . $user['nom']
            ];
            redirect('index.php');
        }
        $error = 'Identifiants incorrects.';
    }
    $pageTitle = 'Connexion';
    require ROOT_PATH . '/includes/header.php';
?>
<section class="form-card">
    <h1>Connexion</h1>
    <p>Connectez-vous avec votre adresse e-mail et votre mot de passe.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
    <label>Identifiant<input type="email" name="login" required value="<?= e($_POST['login'] ?? '') ?>"></label>
    <label>Mot de passe<input type="password" name="password" required></label>
    <button class="button" type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="<?= url('register.php') ?>">Créer un compte</a></p>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
