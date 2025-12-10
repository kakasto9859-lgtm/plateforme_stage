<?php
require_once '../config/init.php';

Auth::requireRole(['enseignant']);
$pdo = Database::getInstance();

// =============================
// STATISTIQUES GLOBALES
// =============================
$valides = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='accepte'")->fetchColumn();
$attente = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='en_attente'")->fetchColumn();
$refuses = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='refuse'")->fetchColumn();

$partenaires = $pdo->query("
    SELECT COUNT(DISTINCT id_ent)
    FROM stages 
    WHERE statut='accepte'
")->fetchColumn();

$total_stages = $pdo->query("SELECT COUNT(*) FROM stages")->fetchColumn();
$total_etudiants = $pdo->query("SELECT COUNT(*) FROM users WHERE role='etudiant'")->fetchColumn();
$total_entreprises = $pdo->query("SELECT COUNT(*) FROM entreprises")->fetchColumn();

// =============================
// RÉPARTITION PAR ANNÉE
// =============================
$stmt = $pdo->query("
    SELECT annee_univ, COUNT(*) AS total
    FROM stages
    GROUP BY annee_univ
    ORDER BY annee_univ DESC
");
$par_annee = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Statistiques générales</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container mt-4 page-animate">

<h2>📊 Statistiques générales</h2>


<!-- ✅ COMPTEURS -->
<div class="row text-center mt-4">

  <div class="col-md-2"><div class="box">👨‍🎓<br>Étudiants<br><b><?= $total_etudiants ?></b></div></div>
  <div class="col-md-2"><div class="box">🏢<br>Entreprises<br><b><?= $total_entreprises ?></b></div></div>
  <div class="col-md-2"><div class="box">📄<br>Stages<br><b><?= $total_stages ?></b></div></div>
  <div class="col-md-2"><div class="box text-success">✅<br>Validés<br><b><?= $valides ?></b></div></div>
  <div class="col-md-2"><div class="box text-warning">⏳<br>En attente<br><b><?= $attente ?></b></div></div>
  <div class="col-md-2"><div class="box text-danger">❌<br>Refusés<br><b><?= $refuses ?></b></div></div>

</div>


<!-- ✅ GRAPHIQUE -->
<div class="row mt-5">
  <div class="col-md-6">
    <div class="box">
      <h5>Répartition des demandes</h5>
      <canvas id="statusChart"></canvas>
    </div>
  </div>


<!-- ✅ PARTENAIRES -->
<div class="col-md-6">
  <div class="box">
    <h5>Entreprises partenaires</h5>
    <p class="display-4 text-center"><?= $partenaires ?></p>
  </div>
</div>
</div>


<!-- ✅ STATS PAR ANNÉE -->
<div class="row mt-5">
<div class="col-md-12">

<div class="box">
<h5>Stages par année</h5>

<table class="table table-bordered table-hover">
<thead>
<tr>
<th>Année universitaire</th>
<th>Nombre de stages</th>
</tr>
</thead>
<tbody>

<?php foreach($par_annee as $a): ?>
<tr>
<td><?= htmlspecialchars($a['annee_univ']) ?></td>
<td><?= (int)$a['total'] ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>
</div>


</div>


<script>
new Chart(document.getElementById('statusChart'), {
    type: 'doughnut',
    data: {
        labels: ['Acceptés', 'Refusés', 'En attente'],
        datasets: [{
            data: [<?= $valides ?>, <?= $refuses ?>, <?= $attente ?>],
        }]
    }
});
</script>

</body>
</html>
