<?php
require_once '../config/init.php';

// ✅ Seul l’admin peut créer une entreprise
Auth::requireRole(['admin']);

$pdo = Database::getInstance();

// ============================
// TRAITEMENT
// ============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // CSRF
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', "Action non autorisée.");
        header("Location: nouvelle_entreprise.php");
        exit;
    }

    // Récupération
    $nom       = trim($_POST['nom'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $ville     = trim($_POST['ville'] ?? '');
    $adresse   = trim($_POST['adresse'] ?? '');
    $nif       = trim($_POST['nif'] ?? '');
    $password  = $_POST['password'] ?? '';

    // Validation
    if (!$nom || !$email || !$telephone || !$ville || !$password) {
        set_flash('danger', "Tous les champs obligatoires doivent être remplis.");
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', "Email invalide.");
    }

    if (strlen($password) < 6) {
        set_flash('danger', "Mot de passe trop court (min 6 caractères).");
    }

    // Vérif email unique
    $check = $pdo->prepare("SELECT id_user FROM users WHERE email = ?");
    $check->execute([$email]);
    if ($check->fetch()) {
        set_flash('danger', "Cet email est déjà enregistré.");
        header("Location: nouvelle_entreprise.php");
        exit;
    }

    // Hash
    $hash = password_hash($password, PASSWORD_BCRYPT);

    // ============================
    // INSERT ENTREPRISE (TABLE entreprises)
    // ============================
    $stmt = $pdo->prepare("
        INSERT INTO entreprises(nom, email, telephone, ville, adresse, nif)
        VALUES(?,?,?,?,?,?)
    ");
    $stmt->execute([$nom, $email, $telephone, $ville, $adresse, $nif]);

    $id_ent = $pdo->lastInsertId();

    // ============================
    // INSERT USER (TABLE users)
    // ============================
    $stmt = $pdo->prepare("
        INSERT INTO users(role, nom, prenom, email, telephone, ville, adresse, nif, password, id_ent)
        VALUES('entreprise', ?, '-', ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$nom, $email, $telephone, $ville, $adresse, $nif, $hash, $id_ent]);

    // Succès
    set_flash('success', "Entreprise créée avec succès.");
    header("Location: liste_entreprises.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Nouvelle Entreprise</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container mt-5 col-md-6">

<h3>Ajouter une entreprise</h3>

<?php display_flash(); ?>

<form method="POST">

<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<input type="text" name="nom" class="form-control mb-2" placeholder="Nom de l’entreprise" required>
<input type="email" name="email" class="form-control mb-2" placeholder="Email">
<input type="text" name="telephone" class="form-control mb-2" placeholder="Téléphone" required>
<input type="text" name="ville" class="form-control mb-2" placeholder="Ville" required>
<input type="text" name="adresse" class="form-control mb-2" placeholder="Adresse">
<input type="text" name="nif" class="form-control mb-2" placeholder="NIF">

<input type="password" name="password" class="form-control mb-2" placeholder="Mot de passe initial">

<button class="btn btn-primary mt-3 w-100">Créer entreprise</button>

</form>

</div>
</body>
</html>
