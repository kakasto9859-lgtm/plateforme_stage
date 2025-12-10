<?php
require_once '../config/init.php';

Auth::requireRole(['etudiant']);
$pdo = Database::getInstance();
$id  = Auth::id();

// On récupère l'utilisateur AVANT le POST (sert pour vérif mot de passe)
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("Utilisateur introuvable.");
}

// ==============================
// MISE A JOUR PROFIL
// ==============================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Erreur de sécurité CSRF.');
        header("Location: edit_profile.php");
        exit;
    }

    $telephone       = trim($_POST['telephone'] ?? '');
    $filiere         = trim($_POST['filiere'] ?? '');
    $current_password= $_POST['current_password'] ?? '';
    $new_password    = $_POST['new_password'] ?? '';
    $confirm_password= $_POST['confirm_password'] ?? '';

    if (empty($telephone) || empty($filiere)) {
        set_flash("danger", "Téléphone et filière sont obligatoires.");
        header("Location: edit_profile.php");
        exit;
    }

    // ==========================
    // GESTION DU MOT DE PASSE
    // ==========================
    $newPasswordHash = null;
    if (!empty($new_password) || !empty($confirm_password) || !empty($current_password)) {

        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            set_flash('danger', 'Pour changer le mot de passe, remplis les trois champs.');
            header("Location: edit_profile.php");
            exit;
        }

        if (!password_verify($current_password, $user['mot_de_passe'])) {
            set_flash('danger', 'Ancien mot de passe incorrect.');
            header("Location: edit_profile.php");
            exit;
        }

        if ($new_password !== $confirm_password) {
            set_flash('danger', 'Les deux nouveaux mots de passe ne correspondent pas.');
            header("Location: edit_profile.php");
            exit;
        }

        if (strlen($new_password) < 8) {
            set_flash('danger', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            header("Location: edit_profile.php");
            exit;
        }

        $newPasswordHash = password_hash($new_password, PASSWORD_DEFAULT);
    }

    // ==========================
    // UPLOAD PHOTO
    // ==========================
    $photo = null;

    if (!empty($_FILES['photo']['name'])) {

        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, $allowed)) {
            set_flash("danger", "Format image non autorisé (jpg, jpeg, png, webp).");
            header("Location: edit_profile.php");
            exit;
        }

        if ($_FILES['photo']['size'] > 2 * 1024 * 1024) {
            set_flash("danger", "Image trop lourde (max 2 Mo).");
            header("Location: edit_profile.php");
            exit;
        }

        // Vérifie que c'est bien une image
        if (!@getimagesize($_FILES['photo']['tmp_name'])) {
            set_flash("danger", "Fichier image invalide.");
            header("Location: edit_profile.php");
            exit;
        }

        $photo = uniqid("user_", true) . "." . $ext;
        $dest  = "assets/uploads/" . $photo;

        if (!move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
            set_flash("danger", "Erreur lors de l'upload de la photo.");
            header("Location: edit_profile.php");
            exit;
        }
    }

    // ==========================
    // UPDATE BDD
    // ==========================
    $sql = "UPDATE users SET telephone = ?, filiere = ?";
    $params = [$telephone, $filiere];

    if ($photo) {
        $sql .= ", photo = ?";
        $params[] = $photo;
    }

    if ($newPasswordHash) {
        $sql .= ", mot_de_passe = ?";
        $params[] = $newPasswordHash;
    }

    $sql .= " WHERE id_user = ?";
    $params[] = $id;

    $stmtUpdate = $pdo->prepare($sql);
    $stmtUpdate->execute($params);

    // ==========================
    // LOG MODIFICATIONS
    // ==========================
    $logStmt = $pdo->prepare("
        INSERT INTO user_logs (id_user, action, details, ip_address, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");

    $details = json_encode([
        'telephone' => $telephone,
        'filiere'   => $filiere,
        'photo'     => $photo ? 'updated' : 'unchanged',
        'password'  => $newPasswordHash ? 'changed' : 'unchanged'
    ]);

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';

    $logStmt->execute([$id, 'update_profile', $details, $ip]);

    set_flash("success", "Profil mis à jour avec succès.");
    header("Location: tableau_de_bord.php");
    exit;
}

// PHOTO ACTUELLE
$photo = $user['photo'] ?? 'default.png';
if (!file_exists("assets/uploads/$photo")) {
    $photo = 'default.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier mon profil</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate mt-5">

<div class="box col-md-6 mx-auto">

<h3 class="text-center">Modifier mon profil</h3>

<?php display_flash(); ?>

<div class="text-center mb-3">
    <img src="assets/uploads/<?= htmlspecialchars($photo) ?>"
         width="110" height="110"
         class="rounded-circle shadow"
         style="object-fit:cover;">
</div>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<label>Téléphone</label>
<input class="form-control mb-2"
       name="telephone"
       value="<?= htmlspecialchars($user['telephone'] ?? '') ?>"
       required>

<label>Filière</label>
<input class="form-control mb-2"
       name="filiere"
       value="<?= htmlspecialchars($user['filiere'] ?? '') ?>"
       required>

<label>Photo de profil</label>
<input type="file" name="photo" class="form-control mb-3">

<hr>
<h5>Changer mon mot de passe</h5>
<p class="text-muted">Laisse ces champs vides si tu ne souhaites pas modifier ton mot de passe.</p>

<label>Ancien mot de passe</label>
<input type="password" name="current_password" class="form-control mb-2">

<label>Nouveau mot de passe</label>
<input type="password" name="new_password" class="form-control mb-2">

<label>Confirmer le nouveau mot de passe</label>
<input type="password" name="confirm_password" class="form-control mb-3">

<button class="btn btn-custom w-100">Mettre à jour</button>

</form>

</div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
