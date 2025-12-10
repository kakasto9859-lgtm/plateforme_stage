<?php
require_once '../config/init.php';  // 🔐 Initialisation globale (config, DB, CSRF, Auth, Session)

// Si déjà connecté → redirection automatique
if (Auth::check()) {
    $role = Auth::role();
    if ($role === 'etudiant') header('Location: tableau_de_bord.php');
    elseif ($role === 'entreprise') header('Location: tableau_entreprise.php');
    elseif ($role === 'enseignant') header('Location: admin_dashboard.php');
    exit;
}

// TRAITEMENT DU FORMULAIRE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sécurité CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Requête invalide (CSRF).');
        header('Location: login.php');
        exit;
    }

    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        set_flash('warning', 'Tous les champs sont obligatoires.');
    } 
    else {

        // TENTATIVE DE CONNEXION
        $result = Auth::login($email, $password);

        /*
          Auth::login retourne :
          - 'OK'        => connexion OK
          - 'inactif'   => compte non activé
          - false       => mauvais identifiants
        */

        if ($result === 'OK') {

            set_flash('success', 'Connexion réussie.');

            // Redirection selon rôle
            $role = Auth::role();
            if ($role === 'etudiant') header('Location: tableau_de_bord.php');
            elseif ($role === 'entreprise') header('Location: tableau_entreprise.php');
            elseif ($role === 'enseignant') header('Location: admin_dashboard.php');
            exit;
        }

        elseif ($result === 'inactif') {
            set_flash('danger', 'Compte non activé. Veuillez vérifier votre email.');
        }

        else {
            set_flash('danger', 'Email ou mot de passe incorrect.');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Connexion | Université de Dosso</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center" href="index.php">
      <img src="assets/img/logo.png" class="logo" alt="UD">
      Université de Dosso — Connexion
    </a>
  </div>
</nav>

<div class="container page-animate">
  <div class="box col-md-5 mx-auto mt-5">

      <h3 class="text-center mb-4">Connexion sécurisée</h3>

      <?php display_flash(); ?>

      <form method="POST" autocomplete="off">
          <input type="hidden" name="csrf_token" value="<?= csrf_token(); ?>">

          <label>Email universitaire :</label>
          <input type="email" name="email" class="form-control mb-3" 
                 placeholder="exemple@univ-dosso.ne" required>

          <label>Mot de passe :</label>
          <input type="password" name="password" class="form-control mb-3" 
                 placeholder="Votre mot de passe" required>

          <button class="btn btn-custom w-100">Se connecter</button>
      </form>

      <div class="text-center mt-3">
          <a href="register.php">Créer un compte</a> |
          <a href="forgot_password.php">Mot de passe oublié ?</a>
      </div>

  </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
