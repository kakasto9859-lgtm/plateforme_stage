<?php
require_once '../config/init.php';

Auth::requireRole(['etudiant']);

$pdo      = Database::getInstance();
$id_user  = Auth::id();

// Récupération de l'id du stage (GET ou POST)
$id_stage = (int)($_GET['id_stage'] ?? ($_POST['id_stage'] ?? 0));

if ($id_stage <= 0) {
    set_flash('danger', 'Stage invalide.');
    header("Location: tableau_de_bord.php");
    exit;
}

// Vérifier que le stage appartient bien à l'étudiant connecté
$stmt = $pdo->prepare("SELECT id_stage FROM stages WHERE id_stage = ? AND id_user = ?");
$stmt->execute([$id_stage, $id_user]);
if (!$stmt->fetch()) {
    set_flash('danger', "Accès non autorisé à ce stage.");
    header("Location: tableau_de_bord.php");
    exit;
}

// =======================
// TRAITEMENT UPLOAD
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Token CSRF invalide.');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    $type = $_POST['type'] ?? '';

    $types_valides = ['cv','lettre','convention','rapport'];
    if (!in_array($type, $types_valides, true)) {
        set_flash('danger', 'Type de document invalide.');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    if (!isset($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Erreur lors de l\'upload du fichier.');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    $file = $_FILES['document'];

    // Vérification extension
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        set_flash('danger', 'Seuls les fichiers PDF sont autorisés (CV, lettre, convention, rapport).');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    // Limite de taille (5 Mo)
    if ($file['size'] > 5 * 1024 * 1024) {
        set_flash('danger', 'Fichier trop volumineux (max 5 Mo).');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    // Vérification MIME
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if ($mime !== 'application/pdf') {
        set_flash('danger', 'Le fichier doit être un PDF valide.');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    // Nom unique & déplacement
    $nom_fichier = uniqid('doc_', true).'.pdf';
    $destination = "assets/uploads/".$nom_fichier;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        set_flash('danger', 'Échec du déplacement du fichier.');
        header("Location: upload_document.php?id_stage=".$id_stage);
        exit;
    }

    // Insertion en base
    $stmt = $pdo->prepare("
        INSERT INTO documents (id_stage, nom_fichier, type, date_upload)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->execute([$id_stage, $nom_fichier, $type]);

    set_flash('success', 'Document envoyé avec succès.');
    header("Location: suivre_stage.php?id_stage=".$id_stage);
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Upload document | Stage</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate mt-5">
  <div class="box col-md-6 mx-auto">

    <h3 class="mb-3 text-center">Ajouter un document au stage</h3>

    <?php display_flash(); ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
        <input type="hidden" name="id_stage" value="<?= (int)$id_stage ?>">

        <label>Type de document</label>
        <select name="type" class="form-control mb-3" required>
            <option value="cv">CV</option>
            <option value="lettre">Lettre de motivation</option>
            <option value="convention">Convention de stage</option>
            <option value="rapport">Rapport de stage</option>
        </select>

        <label>Fichier PDF</label>
        <input type="file" name="document" class="form-control mb-4" required>

        <button class="btn btn-custom w-100">Uploader</button>
    </form>

    <div class="text-center mt-3">
        <a href="suivre_stage.php?id_stage=<?= (int)$id_stage ?>">⬅ Retour au suivi de stage</a>
    </div>

  </div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
