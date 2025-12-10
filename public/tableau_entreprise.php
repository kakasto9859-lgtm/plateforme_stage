<?php
require_once '../config/init.php';

Auth::requireRole(['entreprise']);
$pdo = Database::getInstance();
$id_ent = Auth::user()['id_ent'] ?? 0;

// Récupération de toutes les candidatures de l’entreprise
$stmt = $pdo->prepare("
    SELECT s.*, u.nom, u.prenom, u.email
    FROM stages s
    JOIN users u ON s.id_user = u.id_user
    WHERE s.id_ent = ?
    ORDER BY s.date_creation DESC
");
$stmt->execute([$id_ent]);
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Séparation en catégories
$demandes = [];
$stagiaires = [];

foreach ($stages as $s) {
    if ($s['etat'] === 'valide') {
        $stagiaires[] = $s;
    } else {
        $demandes[] = $s;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Espace Entreprise</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
<div class="container">
  <span class="navbar-brand">Espace Entreprise</span>
  <a href="logout.php" class="btn btn-light">Déconnexion</a>
</div>
</nav>

<div class="container mt-5">

<!-- ================= DEMANDES ================= -->
<h3 class="text-warning">📥 Demandes de stage reçues</h3>

<?php if(empty($demandes)): ?>
<div class="alert alert-info">Aucune demande en attente.</div>
<?php else: ?>

<table class="table table-bordered align-middle">
<thead class="table-dark">
<tr>
  <th>Étudiant</th>
  <th>Email</th>
  <th>Période</th>
  <th>Objectifs</th>
  <th>État</th>
  <th>Documents</th>
  <th>Action</th>
</tr>
</thead>
<tbody>

<?php foreach($demandes as $stage): ?>
<tr>
<td><?= htmlspecialchars($stage['prenom'].' '.$stage['nom']) ?></td>
<td><?= htmlspecialchars($stage['email']) ?></td>
<td><?= $stage['date_debut'].' → '.$stage['date_fin'] ?></td>
<td><?= nl2br(htmlspecialchars($stage['objectifs'])) ?></td>
<td>
<span class="badge <?= 
    $stage['etat']=='en attente'?'bg-warning':
    ($stage['etat']=='refuse'?'bg-danger':'bg-secondary') ?>">
<?= htmlspecialchars($stage['etat']) ?>
</span>
</td>

<td>
<a href="upload_document.php?id_stage=<?= $stage['id_stage'] ?>" class="btn btn-sm btn-secondary">
Voir fichiers
</a>
</td>

<td>
<?php if($stage['etat']=='en attente'): ?>
<a href="valider_candidature.php?id=<?= $stage['id_stage'] ?>&action=valide"
class="btn btn-success btn-sm">Valider</a>

<a href="valider_candidature.php?id=<?= $stage['id_stage'] ?>&action=refuse"
class="btn btn-danger btn-sm">Refuser</a>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
<?php endif; ?>

<hr>

<!-- ================= STAGIAIRES ================= -->
<h3 class="text-success">👨‍🎓 Mes stagiaires</h3>

<?php if(empty($stagiaires)): ?>
<div class="alert alert-dark">Aucun stagiaire validé.</div>
<?php else: ?>

<table class="table table-striped table-bordered">
<thead class="table-success">
<tr>
  <th>Étudiant</th>
  <th>Email</th>
  <th>Période</th>
</tr>
</thead>
<tbody>

<?php foreach($stagiaires as $s): ?>
<tr>
<td><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></td>
<td><?= htmlspecialchars($s['email']) ?></td>
<td><?= $s['date_debut'].' → '.$s['date_fin'] ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
<?php endif; ?>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
