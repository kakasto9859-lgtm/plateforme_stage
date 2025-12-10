<?php
require_once '../config/init.php';
Auth::requireRole(['enseignant','admin']);

$pdo = Database::getInstance();

// ============================
// FILTRES
// ============================
$annee      = $_GET['annee'] ?? '';
$q          = trim($_GET['q'] ?? '');
$entreprise = $_GET['entreprise'] ?? '';

// ============================
// ANNÉES EXISTANTES
// ============================
$years = $pdo->query("
    SELECT DISTINCT annee_univ 
    FROM stages 
    ORDER BY annee_univ DESC
")->fetchAll(PDO::FETCH_COLUMN);

// ============================
// CONDITIONS COMMUNES
// ============================
$params = [];
$where  = " WHERE 1=1 ";

if ($annee !== '') {
    $where  .= " AND s.annee_univ = ? ";
    $params[] = $annee;
}

if ($entreprise !== '') {
    $where .= " AND s.id_ent = ? ";
    $params[] = $entreprise;
}

if ($q !== '') {
    $where .= " AND (u.nom LIKE ? OR u.prenom LIKE ? OR e.nom LIKE ?) ";
    $params[] = "%$q%";
    $params[] = "%$q%";
    $params[] = "%$q%";
}

// ============================
// STATISTIQUES (globales)
// ============================
$sql_stats = "
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN s.etat='en_attente' THEN 1 ELSE 0 END) AS en_attente,
        SUM(CASE WHEN s.etat='valide'     THEN 1 ELSE 0 END) AS valides,
        SUM(CASE WHEN s.etat='refuse'     THEN 1 ELSE 0 END) AS refuses
    FROM stages s
    JOIN users u ON u.id_user = s.id_user
    JOIN entreprises e ON e.id_ent = s.id_ent
    $where
";
$stmt = $pdo->prepare($sql_stats);
$stmt->execute($params);
$stats = $stmt->fetch(PDO::FETCH_ASSOC) ?: ['total'=>0,'en_attente'=>0,'valides'=>0,'refuses'=>0];

// ============================
// STATS PAR ENTREPRISE (graphique)
// ============================
$sql_ent_stats = "
    SELECT e.nom, COUNT(*) AS total
    FROM stages s
    JOIN users u ON u.id_user = s.id_user
    JOIN entreprises e ON e.id_ent = s.id_ent
    $where
    GROUP BY e.id_ent
    ORDER BY total DESC
";
$stmt = $pdo->prepare($sql_ent_stats);
$stmt->execute($params);
$entStats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================
// LISTE DES STAGES
// ============================
$sql_list = "
    SELECT 
        s.*,
        u.nom, u.prenom,
        e.nom AS entreprise
    FROM stages s
    JOIN users u ON u.id_user = s.id_user
    JOIN entreprises e ON e.id_ent = s.id_ent
    $where
    ORDER BY s.date_creation DESC
";
$stmt = $pdo->prepare($sql_list);
$stmt->execute($params);
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================
// LISTE ENTREPRISES (pour filtre)
// ============================
$ents = $pdo->query("SELECT id_ent, nom FROM entreprises ORDER BY nom ASC")->fetchAll(PDO::FETCH_ASSOC);

// Préparation données pour graphiques
$entLabels = array_column($entStats, 'nom');
$entValues = array_map('intval', array_column($entStats, 'total'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Dashboard Enseignant</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="container mt-4">

<h4>📊 Dashboard Enseignant – Suivi des stages</h4>

<!-- FILTRE -->
<form method="GET" class="row g-2 my-3">

  <div class="col-md-2">
    <select name="annee" class="form-control">
      <option value="">Toutes les années</option>
      <?php foreach($years as $y): ?>
        <option value="<?= htmlspecialchars($y) ?>" <?= $annee==$y?'selected':'' ?>>
          <?= htmlspecialchars($y) ?>
        </option>
      <?php endforeach ?>
    </select>
  </div>

  <div class="col-md-3">
    <input type="text" name="q" class="form-control"
           placeholder="Nom, prénom ou entreprise"
           value="<?= htmlspecialchars($q) ?>">
  </div>

  <div class="col-md-3">
    <select name="entreprise" class="form-control">
      <option value="">Toutes les entreprises</option>
      <?php foreach($ents as $e): 
        $sel = $entreprise == $e['id_ent'] ? 'selected' : ''; ?>
        <option value="<?= $e['id_ent'] ?>" <?= $sel ?>>
          <?= htmlspecialchars($e['nom']) ?>
        </option>
      <?php endforeach ?>
    </select>
  </div>

  <div class="col-md-2">
    <button class="btn btn-primary w-100">Filtrer</button>
  </div>

  <div class="col-md-2">
    <a href="dashboard_enseignant.php" class="btn btn-outline-secondary w-100">Reset</a>
  </div>

</form>

<!-- STATS CARTES -->
<div class="row my-3 text-center">
<?php
$cards = [
 ['Total demandes',$stats['total'],'secondary'],
 ['En attente',$stats['en_attente'],'warning'],
 ['Validés',$stats['valides'],'success'],
 ['Refusés',$stats['refuses'],'danger'],
];
foreach($cards as $c):
?>
  <div class="col-md-3 mb-2">
    <div class="card border-<?= $c[2] ?>">
      <div class="card-body">
        <h6><?= htmlspecialchars($c[0]) ?></h6>
        <h3><?= (int)$c[1] ?></h3>
      </div>
    </div>
  </div>
<?php endforeach ?>
</div>

<!-- GRAPHIQUES -->
<div class="row my-4">
  <div class="col-md-6 mb-3">
    <h6 class="text-center">Répartition par statut</h6>
    <canvas id="chartStatus" height="180"></canvas>
  </div>
  <div class="col-md-6 mb-3">
    <h6 class="text-center">Nombre de stages par entreprise</h6>
    <canvas id="chartEntreprise" height="180"></canvas>
  </div>
</div>

<!-- TABLE DES STAGES -->
<table class="table table-bordered table-hover align-middle">
<thead class="table-light">
<tr>
  <th>Étudiant</th>
  <th>Entreprise</th>
  <th>Année</th>
  <th>Période</th>
  <th>Statut</th>
  <th>Avis enseignant</th>
  <th>Actions</th>
</tr>
</thead>
<tbody>

<?php if(empty($stages)): ?>
  <tr><td colspan="7" class="text-center">Aucun résultat</td></tr>
<?php endif; ?>

<?php foreach($stages as $s):
  $badge='bg-warning'; $lib='En attente';
  if($s['etat']=='valide'){ $badge='bg-success'; $lib='Validé'; }
  if($s['etat']=='refuse'){ $badge='bg-danger'; $lib='Refusé'; }
?>
<tr>
  <td><?= htmlspecialchars($s['prenom'].' '.$s['nom']) ?></td>

  <td>
    <!-- lien pour voir tous les étudiants affectés à cette entreprise -->
    <a href="entreprise_etudiants.php?id_ent=<?= (int)$s['id_ent'] ?>">
      <?= htmlspecialchars($s['entreprise']) ?>
    </a>
  </td>

  <td><?= htmlspecialchars($s['annee_univ']) ?></td>
  <td><?= htmlspecialchars($s['date_debut'].' → '.$s['date_fin']) ?></td>
  <td><span class="badge <?= $badge ?>"><?= $lib ?></span></td>

  <td>
    <?php if (!empty($s['commentaire_enseignant'])): ?>
      <?= nl2br(htmlspecialchars($s['commentaire_enseignant'])) ?>
    <?php else: ?>
      <span class="text-muted">—</span>
    <?php endif; ?>
  </td>

  <td>
    <a href="voir_stage.php?id=<?= (int)$s['id_stage'] ?>" class="btn btn-sm btn-info mb-1">
      Détails
    </a>
    <?php if ($s['etat'] === 'valide'): ?>
      <a href="export_stage_pdf.php?id_stage=<?= (int)$s['id_stage'] ?>" class="btn btn-sm btn-success mb-1" target="_blank">
        PDF
      </a>
    <?php endif; ?>
  </td>
</tr>
<?php endforeach; ?>

</tbody>
</table>

</div>

<script>
// Données pour le graphique des statuts
const statusLabels = ['En attente','Validés','Refusés'];
const statusData   = [
  <?= (int)$stats['en_attente'] ?>,
  <?= (int)$stats['valides'] ?>,
  <?= (int)$stats['refuses'] ?>
];

// Données pour le graphique des entreprises
const entLabels = <?= json_encode($entLabels, JSON_UNESCAPED_UNICODE) ?>;
const entValues = <?= json_encode($entValues, JSON_NUMERIC_CHECK) ?>;

// Graphique doughnut statuts
if (document.getElementById('chartStatus')) {
  new Chart(document.getElementById('chartStatus'), {
    type: 'doughnut',
    data: {
      labels: statusLabels,
      datasets: [{ data: statusData }]
    },
    options: {
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });
}

// Graphique bar par entreprise
if (document.getElementById('chartEntreprise')) {
  new Chart(document.getElementById('chartEntreprise'), {
    type: 'bar',
    data: {
      labels: entLabels,
      datasets: [{
        data: entValues
      }]
    },
    options: {
      plugins: { legend: { display: false } },
      scales: {
        y: { beginAtZero: true, ticks: { precision: 0 } }
      }
    }
  });
}
</script>

</body>
</html>
