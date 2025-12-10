<?php
require_once '../config/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================
    // CSRF TOKEN
    // ======================
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token CSRF invalide.');
        header("Location: forgot_password.php"); exit;
    }

    // ======================
    // EMAIL
    // ======================
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);

    if (!$email) {
        set_flash('danger', "Email invalide.");
        header("Location: forgot_password.php"); exit;
    }

    $pdo = Database::getInstance();

    // ======================
    // UTILISATEUR EXISTE ?
    // ======================
    $stmt = $pdo->prepare("SELECT id_user, prenom, nom FROM users WHERE email=? AND is_active=1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        set_flash('danger', "Aucun compte actif trouvé.");
        header("Location: forgot_password.php"); exit;
    }

    // ======================
    // TOKEN RESET
    // ======================
    $token = bin2hex(random_bytes(32));
    $expire = date('Y-m-d H:i:s', strtotime('+30 minutes'));

    $stmt = $pdo->prepare("
        UPDATE users
        SET reset_token=?, reset_expires=?
        WHERE id_user=?
    ");
    $stmt->execute([$token, $expire, $user['id_user']]);

    // ======================
    // EMAIL
    // ======================
    $lien = BASE_URL . "/public/reset_password.php?token=$token";

    $message = "
Bonjour {$user['prenom']}

Vous avez demandé la réinitialisation de votre mot de passe.

Cliquez ici :
$lien

Lien valide 30 minutes.

Université de Dosso
";

    mail($email, "Réinitialisation du mot de passe", $message);

    set_flash('success', "Email envoyé. Vérifie ta boîte de réception.");
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mot de passe oublié | Université de Dosso</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate">
<div class="box col-md-5 mx-auto mt-5">

<h4 class="text-center">Mot de passe oublié</h4>

<?php display_flash(); ?>

<form method="POST">
<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<input type="email" name="email" class="form-control mb-3"
       placeholder="Votre email universitaire" required>

<button class="btn btn-custom w-100">Envoyer lien de réinitialisation</button>

<div class="text-center mt-3">
<a href="login.php">Retour connexion</a>
</div>

</form>
</div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
