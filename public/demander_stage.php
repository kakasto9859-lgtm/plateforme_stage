<?php
require_once '../config/init.php';
Auth::requireRole(['etudiant']);

$pdo = Database::getInstance();
$id_user = Auth::id();

/* ============================
   ENTREPRISES DISPONIBLES
============================ */
$entreprises = $pdo->query("SELECT id_ent, nom FROM entreprises ORDER BY nom")->fetchAll();

/* ============================
   ENVOI DU FORMULAIRE
============================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    /* CSRF */
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger','Erreur sécurité CSRF.');
        header("Location: demander_stage.php");
        exit;
    }

    // Données
    $id_ent = (int) $_POST['entreprise'];
    $tuteur = trim($_POST['tuteur']);
    $date_debut = $_POST['date_debut'];
    $date_fin = $_POST['date_fin'];
    $objectifs = trim($_POST['objectifs']);
    $annee_univ = trim($_POST['annee_univ']);

    // Validation
    if (!$id_ent || !$tuteur || !$date_debut || !$date_fin || !$annee_univ) {
        set_flash('danger','Tous les champs sont obligatoires.');
    }
    elseif (strtotime($date_debut) >= strtotime($date_fin)) {
        set_flash('danger','Dates invalides.');
    }
    else {

        // Insertion
        $stmt = $pdo->prepare("
            INSERT INTO stages
            (id_user,id_ent,tuteur,date_debut,date_fin,objectifs,annee_univ,etat,date_demande)
            VALUES (?,?,?,?,?,?,?, 'en_attente', NOW())
        ");

        $stmt->execute([
            $id_user,
            $id_ent,
            htmlspecialchars($tuteur),
            $date_debut,
            $date_fin,
            htmlspecialchars($objectifs),
            htmlspecialchars($annee_univ)
        ]);

        set_flash('success',"Demande de stage envoyée avec succès.");

        header("Location: tableau_de_bord.php");
        exit;
    }
}

/* CSRF TOKEN */
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Demande de stage</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark fixed-top">
<div class="container">
<a href="tableau_de_bord.php" class="navbar-brand">← Retour</a>
</div>
</nav>

<div class="container page-animate">
<div class="box col-md-7 mx-auto mt-5">

<h4 class="mb-3 text-center">Demande de stage</h4>

<?php display_flash(); ?>

<form method="POST">

<input type="hidden" name="csrf_token" value="<?= $token ?>">

<label>Entreprise</label>
<select name="entreprise" class="form-control mb-2" required>
<option value="">-- Choisir entreprise --</option>
<?php foreach($entreprises as $e): ?>
<option value="<?= $e['id_ent'] ?>"><?= htmlspecialchars($e['nom']) ?></option>
<?php endforeach; ?>
</select>

<label>Tuteur</label>
<input type="text" name="tuteur" class="form-control mb-2" placeholder="Nom du tuteur" required>

<label>Date de début</label>
<input type="date" name="date_debut" class="form-control mb-2" required>

<label>Date de fin</label>
<input type="date" name="date_fin" class="form-control mb-2" required>

<label>Année universitaire</label>
<input type="text" name="annee_univ" class="form-control mb-2" placeholder="2024-2025" required>

<label>Objectifs du stage</label>
<textarea name="objectifs" class="form-control mb-3" rows="4"></textarea>

<button class="btn btn-custom w-100">Envoyer la demande</button>

</form>

</div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
