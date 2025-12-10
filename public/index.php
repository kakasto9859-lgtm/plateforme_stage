<?php
require_once '../config/init.php';

// Connexion BDD
$pdo = Database::getInstance();

// Statistiques
$totalEtudiants   = $pdo->query("SELECT COUNT(*) FROM users WHERE role='etudiant'")->fetchColumn();
$totalEntreprises = $pdo->query("SELECT COUNT(*) FROM entreprises")->fetchColumn();
$totalStages      = $pdo->query("SELECT COUNT(*) FROM stages")->fetchColumn();

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Université de Dosso | Plateforme de gestion des stages</title>

<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="Plateforme officielle de gestion des stages de l’Université de Dosso">
<meta name="author" content="Université de Dosso">

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark fixed-top bg-dark shadow">
<div class="container">

<a class="navbar-brand d-flex align-items-center" href="index.php">
<img src="assets/img/logo.png" class="logo me-2" alt="Université de Dosso">
<strong>Université de Dosso</strong>
</a>

<div class="d-flex align-items-center">
<?php if (Auth::check()): ?>
<span class="text-white me-3">
👋 <?= htmlspecialchars($user['prenom']) ?>
</span>

<a href="logout.php" class="btn btn-danger btn-sm">Déconnexion</a>

<?php else: ?>

<a href="login.php" class="btn btn-outline-light me-2 btn-sm">Connexion</a>
<a href="register.php" class="btn btn-warning btn-sm">Inscription</a>

<?php endif; ?>
</div>

</div>
</nav>

<!-- HERO -->
<header class="hero d-flex align-items-center text-center text-white">
<div class="container">

<h1 class="fw-bold">Plateforme Officielle de Gestion des Stages</h1>
<p class="lead mt-3">
Un espace unique pour les demandes de stage, la validation,
les documents et les attestations officielles.
</p>

<?php if (!Auth::check()): ?>
<a href="login.php" class="btn btn-primary btn-lg me-2">Connexion</a>
<a href="register.php" class="btn btn-success btn-lg">Créer un compte</a>

<?php else: ?>

<?php if (Auth::role() === 'etudiant'): ?>
<a href="tableau_de_bord.php" class="btn btn-primary btn-lg">Mon espace étudiant</a>
<?php elseif (Auth::role() === 'entreprise'): ?>
<a href="tableau_entreprise.php" class="btn btn-primary btn-lg">Espace entreprise</a>
<?php elseif (Auth::role() === 'enseignant'): ?>
<a href="admin_dashboard.php" class="btn btn-danger btn-lg">Espace enseignant</a>
<?php elseif (Auth::role() === 'admin'): ?>
<a href="admin_dashboard.php" class="btn btn-danger btn-lg">Espace administrateur</a>
<?php endif; ?>

<?php endif; ?>

</div>
</header>

<!-- STATISTIQUES -->
<section class="container my-5 page-animate">
<div class="row text-center">

<div class="col-md-4 mb-3">
<div class="box shadow-sm">
<h2>🎓 Étudiants</h2>
<p class="display-5 fw-bold"><?= (int)$totalEtudiants ?></p>
</div>
</div>

<div class="col-md-4 mb-3">
<div class="box shadow-sm">
<h2>🏢 Entreprises partenaires</h2>
<p class="display-5 fw-bold"><?= (int)$totalEntreprises ?></p>
</div>
</div>

<div class="col-md-4 mb-3">
<div class="box shadow-sm">
<h2>📄 Stages enregistrés</h2>
<p class="display-5 fw-bold"><?= (int)$totalStages ?></p>
</div>
</div>

</div>
</section>

<!-- AVANTAGES -->
<section class="bg-light py-5">
<div class="container">
<div class="row text-center">

<div class="col-md-3 mb-3">
<div class="box">
<h5>📁 Dépôt de documents</h5>
<p>CV, lettres, conventions et rapports PDF.</p>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="box">
<h5>✅ Validation sécurisée</h5>
<p>Validation et signature électronique.</p>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="box">
<h5>📊 Suivi des demandes</h5>
<p>Statut en temps réel.</p>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="box">
<h5>📄 Attestation PDF</h5>
<p>Documents officiels téléchargeables.</p>
</div>
</div>

</div>
</div>
</section>

<!-- FOOTER -->
<footer class="bg-dark text-light mt-5 pt-4">
<div class="container">
<div class="row">

<div class="col-md-4">
<h5>Université de Dosso</h5>
<p>
Institution publique d’enseignement supérieur, engagée pour
la formation et la recherche scientifique.
</p>
</div>

<div class="col-md-4">
<h5>Contact</h5>
<p>📍 Dosso, Niger</p>
<p>📞 +227 20 65 05 20</p>
<p>✉️ contact@univ-dosso.ne</p>
</div>

<div class="col-md-4">
<h5>Réseaux sociaux</h5>
<p><a href="https://www.facebook.com/UDO.INFOS" class="text-light" target="_blank">Facebook</a></p>
<p>WhatsApp</p>
<p>YouTube</p>
<p>LinkedIn</p>
</div>

</div>

<hr>

<p class="text-center small mb-0">
© <?= date('Y') ?> Université de Dosso — Plateforme officielle de gestion des stages.
</p>

</div>
</footer>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
