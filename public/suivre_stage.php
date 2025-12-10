<?php
require_once '../config/init.php';
Auth::requireRole(['etudiant']);

$pdo = Database::getInstance();
$id_user  = Auth::id();
$id_stage = (int)($_GET['id_stage'] ?? 0);

// =====================
// VÉRIFICATION PROPRIÉTÉ DU STAGE
// =====================
$stmt = $pdo->prepare("
    SELECT s.*, e.nom AS entreprise
    FROM stages s
    JOIN entreprises e ON s.id_ent = e.id_ent
    WHERE s.id_stage = ? AND s.id_user = ?
");
$stmt->execute([$id_stage, $id_user]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage) {
    die("❌ Accès interdit ou stage inexistant.");
}

// =====================
// DOCUMENTS
// =====================
$docs = $pdo->prepare("SELECT * FROM documents WHERE id_stage = ? ORDER BY id_doc DESC");
$docs->execute([$id_stage]);
$documents = $docs->fetchAll(PDO::FETCH_ASSOC);

// =====================
// BADGE STATUT
// =====================
$statut = $stage['etat'] ?? 'en_attente';
$badge = [
  'en_attente' => 'secondary',
  'valide'     => 'success',
  'refuse'     => 'danger'
];

$statut_texte = [
  'en_attente' => 'En attente',
  'valide'     => 'Validé',
  'refuse'     => 'Refusé'
];

// =====================
// TOKEN CSRF
// =====================
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Suivi du stage</title>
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

<h4 class="mb-4 text-center">Dossier de stage</h4>

<?php display_flash(); ?>

<!-- ================= STAGE INFOS ================= -->
<div class="box mb-4">

<h5>Informations générales</h5>

<table class="table">
<tr><th>Entreprise</th><td><?= htmlspecialchars($stage['entreprise']) ?></td></tr>
<tr><th>Tuteur</th><td><?= htmlspecialchars($stage['tuteur']) ?></td></tr>
<tr><th>Période</th><td><?= $stage['date_debut'] ?> → <?= $stage['date_fin'] ?></td></tr>
<tr><th>Année universitaire</th><td><?= htmlspecialchars($stage['annee_univ']) ?></td></tr>
<tr>
  <th>État</th>
  <td>
    <span class="badge bg-<?= $badge[$statut] ?>">
      <?= $statut_texte[$statut] ?>
    </span>
  </td>
</tr>
<tr>
  <th>Commentaire enseignant</th>
  <td><?= nl2br(htmlspecialchars($stage['commentaire_enseignant'] ?? '—')) ?></td>
</tr>
</table>

</div>

<!-- ================= DOCUMENTS ================= -->
<div class="box mb-4">
<h5>Documents</h5>

<!-- UPLOAD -->
<form method="POST" action="upload_document.php" enctype="multipart/form-data">
<input type="hidden" name="id_stage" value="<?= $id_stage ?>">
<input type="hidden" name="csrf_token" value="<?= $token ?>">

<div class="row">
<div class="col-md-4">
  <select name="type" class="form-control" required>
    <option value="">Type de document</option>
    <option value="cv">CV</option>
    <option value="lettre">Lettre</option>
    <option value="convention">Convention</option>
    <option value="rapport">Rapport</option>
  </select>
</div>

<div class="col-md-5">
  <input type="file" name="document" class="form-control" required>
</div>

<div class="col-md-3">
  <button class="btn btn-custom w-100">Uploader</button>
</div>
</div>
</form>

<hr>

<!-- LISTE -->
<?php if (empty($documents)): ?>
<p class="text-muted">Aucun document.</p>
<?php else: ?>
<table class="table table-sm">
<tr><th>Type</th><th>Date</th><th>Fichier</th></tr>
<?php foreach($documents as $d): ?>
<tr>
<td><?= ucfirst($d['type']) ?></td>
<td><?= $d['date_upload'] ?></td>
<td>
<a class="btn btn-sm btn-outline-primary"
   href="telecharger_document.php?id=<?= $d['id_doc'] ?>" target="_blank">
   Télécharger
</a>
</td>
</tr>
<?php endforeach; ?>
</table>
<?php endif; ?>

</div>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
