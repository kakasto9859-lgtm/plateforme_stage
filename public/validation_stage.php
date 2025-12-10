<?php
require_once '../config/init.php';

// ✅ Accès sécurisé
Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

// ==========================
// RÉCUPÉRATION DES STAGES
// ==========================
$stmt = $pdo->query("
    SELECT 
        s.*,
        e.nom    AS nom_entreprise,
        u.nom    AS nom_etud,
        u.prenom AS prenom_etud
    FROM stages s
    LEFT JOIN entreprises e ON e.id_ent = s.id_ent
    LEFT JOIN users u ON u.id_user = s.id_user
    ORDER BY s.date_demande DESC
");
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Validation des stages | Université de Dosso</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">

</head>
<body>

<div class="container page-animate mt-5">

<h3 class="mb-3">📋 Validation des demandes de stage</h3>

<table class="table table-hover table-bordered align-middle shadow-sm">

<thead>
<tr>
    <th>Étudiant</th>
    <th>Entreprise</th>
    <th>Année</th>
    <th>Période</th>
    <th>Statut</th>
    <th>Action</th>
</tr>
</thead>

<tbody>

<?php if(empty($stages)): ?>
<tr>
  <td colspan="6" class="text-center text-muted">
      Aucune demande pour le moment.
  </td>
</tr>
<?php endif; ?>

<?php foreach($stages as $st): ?>

<?php
$status = 'En attente';
$badge = 'bg-warning';

if ($st['statut'] === 'accepte') {
    $status = 'Accepté';
    $badge = 'bg-success';
}
elseif ($st['statut'] === 'refuse') {
    $status = 'Refusé';
    $badge = 'bg-danger';
}
?>

<tr>

<td><?= htmlspecialchars($st['prenom_etud']." ".$st['nom_etud']) ?></td>

<td><?= htmlspecialchars($st['nom_entreprise'] ?? '—') ?></td>

<td><?= htmlspecialchars($st['annee_univ']) ?></td>

<td>
    <?= htmlspecialchars($st['date_debut']) ?>
     →
    <?= htmlspecialchars($st['date_fin']) ?>
</td>

<td>
  <span class="badge <?= $badge ?>">
      <?= $status ?>
  </span>
</td>

<td>
    <a href="voir_stage.php?id_stage=<?= (int)$st['id_stage'] ?>" 
       class="btn btn-sm btn-outline-primary">
        Voir
    </a>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
