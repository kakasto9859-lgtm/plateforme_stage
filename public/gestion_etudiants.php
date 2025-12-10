<?php
require_once '../config/init.php';

// Accès réservé à l'enseignant
Auth::requireRole(['enseignant']);

$pdo = Database::getInstance();

// -------- REQUÊTE AVEC FILTRES --------
$sql = "SELECT * FROM users WHERE role = 'etudiant'";
$params = [];

if(!empty($_GET['filiere'])){
    $sql .= " AND filiere LIKE ?";
    $params[] = "%".$_GET['filiere']."%";
}

if(!empty($_GET['matricule'])){
    $sql .= " AND matricule = ?";
    $params[] = $_GET['matricule'];
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<title>Gestion des étudiants</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
  <div class="container">
      <a class="navbar-brand" href="admin_dashboard.php">Admin</a>
      <a href="export_etudiants.php" class="btn btn-success">Exporter Excel</a>
  </div>
</nav>

<div class="container page-animate">

<h3 class="mt-4">Liste des étudiants</h3>

<!-- FORMULAIRE DE RECHERCHE -->
<form method="GET" class="row g-2 mb-3">
  <div class="col-md-4">
      <input name="filiere" class="form-control" placeholder="Rechercher par filière"
             value="<?= htmlspecialchars($_GET['filiere'] ?? '') ?>">
  </div>
  <div class="col-md-4">
      <input name="matricule" class="form-control" placeholder="Rechercher par matricule"
             value="<?= htmlspecialchars($_GET['matricule'] ?? '') ?>">
  </div>
  <div class="col-md-4">
      <button class="btn btn-primary w-100">Rechercher</button>
  </div>
</form>

<!-- TABLEAU -->
<table class="table table-bordered table-hover">
<thead>
<tr>
  <th>Matricule</th>
  <th>Nom</th>
  <th>Prénom</th>
  <th>Téléphone</th>
  <th>Filière</th>
  <th>Email</th>
</tr>
</thead>
<tbody>
  <table class="table table-bordered table-hover">
<thead>
<tr>
  <th>Photo</th>
  <th>Nom</th>
  <th>Prénom</th>
  <th>Email</th>
  <th>Filière</th>
  <th>Badge</th>
</tr>
</thead>
<tbody>
<?php foreach($etudiants as $e): 
    $photo = $e['photo'] ?? 'default.png';
    if (!file_exists("assets/uploads/$photo")) {
        $photo = 'default.png';
    }
?>
<tr>
  <td>
    <img src="assets/uploads/<?= htmlspecialchars($photo) ?>"
         width="45" height="45"
         class="rounded-circle"
         style="object-fit:cover;">
  </td>
  <td><?= htmlspecialchars($e['nom']) ?></td>
  <td><?= htmlspecialchars($e['prenom']) ?></td>
  <td><?= htmlspecialchars($e['email']) ?></td>
  <td><?= htmlspecialchars($e['filiere'] ?? '-') ?></td>
  <td>
    <span class="badge bg-primary">
      Étudiant <?= htmlspecialchars($e['filiere'] ?? '') ?>
    </span>
  </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<?php foreach($etudiants as $e): ?>
<tr>
  <td><?= htmlspecialchars($e['matricule'] ?? '') ?></td>
  <td><?= htmlspecialchars($e['nom']) ?></td>
  <td><?= htmlspecialchars($e['prenom']) ?></td>
  <td><?= htmlspecialchars($e['telephone'] ?? '') ?></td>
  <td><?= htmlspecialchars($e['filiere'] ?? '') ?></td>
  <td><?= htmlspecialchars($e['email']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

</div>
<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
