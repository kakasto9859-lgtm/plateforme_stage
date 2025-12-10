<?php
require_once '../config/init.php';

Auth::requireRole(['enseignant']);
$pdo = Database::getInstance();


// ===========================
// COMPTEURS
// ===========================
$total_etudiants  = $pdo->query("SELECT COUNT(*) FROM users WHERE role='etudiant'")->fetchColumn();
$total_entreprises= $pdo->query("SELECT COUNT(*) FROM entreprises")->fetchColumn();
$total_stages     = $pdo->query("SELECT COUNT(*) FROM stages")->fetchColumn();
$stages_attente   = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='en_attente'")->fetchColumn();
$stages_valides   = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='accepte'")->fetchColumn();
$stages_refuses   = $pdo->query("SELECT COUNT(*) FROM stages WHERE statut='refuse'")->fetchColumn();


// ===========================
// HISTORIQUE DES DECISIONS
// ===========================
$historique = $pdo->query("
    SELECT s.id_stage, u.nom, u.prenom, s.statut, s.date_decision
    FROM stages s
    JOIN users u ON s.id_user = u.id_user
    WHERE s.date_decision IS NOT NULL
    ORDER BY s.date_decision DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);


// ===========================
// NOTIFICATIONS ADMIN
// ===========================
$notification = new Notification();
$notifications = $notification->unread(Auth::id());


?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard Enseignant</title>

<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>
<body>

<div class="container page-animate mt-4">

<h2>📊 Tableau de bord enseignant</h2>

<!-- COMPTEURS -->
<div class="row text-center mt-4">

  <div class="col-md-2">
    <div class="box">
      <h6>Étudiants</h6>
      <h3><?= $total_etudiants ?></h3>
    </div>
  </div>

  <div class="col-md-2">
    <div class="box">
      <h6>Entreprises</h6>
      <h3><?= $total_entreprises ?></h3>
    </div>
  </div>

  <div class="col-md-2">
    <div class="box">
      <h6>Stages</h6>
      <h3><?= $total_stages ?></h3>
    </div>
  </div>

  <div class="col-md-2">
    <div class="box">
      <h6>En attente</h6>
      <h3><?= $stages_attente ?></h3>
    </div>
  </div>

  <div class="col-md-2">
    <div class="box">
      <h6>Validés</h6>
      <h3><?= $stages_valides ?></h3>
    </div>
  </div>

  <div class="col-md-2">
    <div class="box">
      <h6>Refusés</h6>
      <h3><?= $stages_refuses ?></h3>
    </div>
  </div>

</div>


<!-- GRAPHIQUE -->
<div class="row mt-5">
  <div class="col-md-6">
    <div class="box">
      <h5>📈 État des demandes de stage</h5>
      <canvas id="chart"></canvas>
    </div>
  </div>

<!-- HISTORIQUE -->
<div class="col-md-6">
<div class="box">
<h5>🕓 Dernières décisions</h5>

<table class="table table-sm">
<thead>
<tr>
<th>Étudiant</th>
<th>Statut</th>
<th>Date</th>
</tr>
</thead>
<tbody>

<?php foreach($historique as $h): ?>
<tr>
<td><?= htmlspecialchars($h['nom']." ".$h['prenom']) ?></td>
<td>
<?php if($h['statut']=='accepte'): ?>
<span class="badge bg-success">Accepté</span>
<?php elseif($h['statut']=='refuse'): ?>
<span class="badge bg-danger">Refusé</span>
<?php else: ?>
<span class="badge bg-warning">En attente</span>
<?php endif; ?>
</td>
<td><?= date('d/m/Y', strtotime($h['date_decision'])) ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>
</div>
</div>


<!-- 🔔 NOTIFICATIONS -->
<div class="row mt-5">
<div class="col-md-12">
<div class="box">

<h5>🔔 Notifications</h5>

<?php if(empty($notifications)): ?>
<div class="alert alert-success">Aucune notification.</div>
<?php else: ?>
<?php foreach($notifications as $n): ?>
<div class="alert alert-info d-flex justify-content-between align-items-center">
  <?= htmlspecialchars($n['message']) ?>
  <form method="POST" action="mark_read.php">
      <input type="hidden" name="id" value="<?= $n['id_notif'] ?>">
      <button class="btn btn-sm btn-light">Marquer lu</button>
  </form>
</div>
<?php endforeach; ?>
<?php endif; ?>

</div>
</div>
</div>


<!-- MENU ADMIN -->
<div class="box mt-4">
<h5>⚙️ Menu d'administration</h5>

<a href="gestion_etudiants.php" class="btn btn-custom m-1">Étudiants</a>
<a href="gestion_entreprises.php" class="btn btn-custom m-1">Entreprises</a>
<a href="validation_stage.php" class="btn btn-custom m-1">Valider les stages</a>
<a href="statistiques.php" class="btn btn-custom m-1">Statistiques</a>
<a href="generate_attestation.php?id_stage=<?= $stage['id_stage'] ?>" 
   class="btn btn-danger" target="_blank">
   📄 Attestation PDF
</a>

</div>

</div>


<script>
new Chart(document.getElementById('chart'), {
    type: 'doughnut',
    data: {
        labels: ['Accepté', 'Refusé', 'En attente'],
        datasets: [{
            data: [<?= $stages_valides ?>, <?= $stages_refuses ?>, <?= $stages_attente ?>],
        }]
    }
});
</script>

</body>
</html>
