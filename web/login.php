<?php
    require_once 'config.php';
    require_once 'includes/functions.php';
    $error = '';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $login = strtolower(trim($_POST['login'] ?? ''));
        $password = $_POST['password'] ?? '';
        $stmt = $pdo->prepare('SELECT u.id_utilisateur, u.login, u.mot_de_passe, u.role,
                                    u.id_personne, p.nom, p.prenom
                            FROM UTILISATEUR u
                            JOIN PERSONNE p ON p.id_personne = u.id_personne
                            WHERE u.login = :login');
        $stmt->execute(['login'=>$login]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_utilisateur'=>$user['id_utilisateur'],
                'id_personne'=>$user['id_personne'],
                'role'=>$user['role'],
                'name'=>$user['prenom'] . ' ' . $user['nom']
            ];
            header('Location: index.php');
            exit;
        }
        $error = 'Identifiants incorrects.';
    }
    $pageTitle = 'Connexion';
    require 'includes/header.php';
?>
<section class="form-card">
    <h1>Connexion</h1>
    <p>Connectez-vous avec votre adresse e-mail et votre mot de passe.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
    <label>Adresse e-mail<input type="email" name="login" required value="<?= e($_POST['login'] ?? '') ?>"></label>
    <label>Mot de passe<input type="password" name="password" required></label>
    <button class="button" type="submit">Se connecter</button>
    </form>
    <p>Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
</section>
<?php require 'includes/footer.php'; ?>
