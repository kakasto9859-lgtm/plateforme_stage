<?php
require_once '../config/init.php';

// ✅ ADMIN seulement
Auth::requireRole(['admin']);
$pdo = Database::getInstance();

/* =============================
   ID entreprise
============================= */
$id_ent = (int)($_GET['id_ent'] ?? 0);
if ($id_ent <= 0) {
    die("ID invalide");
}

/* =============================
   RÉCUPÉRATION DONNÉES
============================= */
$stmt = $pdo->prepare("SELECT * FROM entreprises WHERE id_ent = ?");
$stmt->execute([$id_ent]);
$entreprise = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$entreprise) {
    die("Entreprise introuvable");
}

/* =============================
   TRAITEMENT MODIFICATION
============================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', "Action non autorisée.");
        header("Location: edit_entreprise.php?id_ent=".$id_ent);
        exit;
    }

    // Champs
    $nom       = trim($_POST['nom']);
    $email     = trim($_POST['email']);
    $telephone = trim($_POST['telephone']);
    $ville     = trim($_POST['ville']);
    $adresse   = trim($_POST['adresse']);
    $nif       = trim($_POST['nif']);

    // Vérifications
    if (!$nom || !$telephone || !$ville) {
        set_flash('danger', "Nom, téléphone et ville sont obligatoires.");
    }

    if ($email && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', "Email invalide.");
    }

    // Email unique (autres entreprises)
    $check = $pdo->prepare("SELECT id_ent FROM entreprises WHERE email = ? AND id_ent != ?");
    $check->execute([$email, $id_ent]);
    if ($check->fetch()) {
        set_flash('danger', "Cet email est déjà utilisé.");
        header("Location: edit_entreprise.php?id_ent=".$id_ent);
        exit;
    }

    // Mise à jour table entreprises
    $stmt = $pdo->prepare("
        UPDATE entreprises
        SET nom=?, email=?, telephone=?, ville=?, adresse=?, nif=?
        WHERE id_ent=?
    ");
    $stmt->execute([$nom, $email, $telephone, $ville, $adresse, $nif, $id_ent]);

    // Mise à jour table users (entreprise correspondante)
    $stmt = $pdo->prepare("
        UPDATE users
        SET nom=?, email=?, telephone=?, ville=?, adresse=?, nif=?
        WHERE id_ent=?
    ");
    $stmt->execute([$nom, $email, $telephone, $ville, $adresse, $nif, $id_ent]);

    set_flash('success', "Entreprise mise à jour avec succès.");
    header("Location: liste_entreprises.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier entreprise</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>
<body>

<div class="container mt-5 col-md-6">

<h3>Modifier entreprise</h3>

<?php display_flash(); ?>

<form method="POST">

<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<input type="text" name="nom" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['nom']) ?>" required>

<input type="email" name="email" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['email']) ?>">

<input type="text" name="telephone" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['telephone']) ?>" required>

<input type="text" name="ville" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['ville']) ?>" required>

<input type="text" name="adresse" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['adresse']) ?>">

<input type="text" name="nif" class="form-control mb-2"
       value="<?= htmlspecialchars($entreprise['nif']) ?>">

<button class="btn btn-primary w-100 mt-3">Enregistrer</button>

</form>

</div>
</body>
</html>
