<?php
require_once '../config/init.php';
Auth::requireRole(['enseignant']); // Accès réservé admin / enseignant

$pdo = Database::getInstance();

// Recherche entreprise
$where = "";
$params = [];

if (!empty($_GET['q'])) {
    $where = "WHERE nom LIKE ?";
    $params[] = "%" . $_GET['q'] . "%";
}

// Récupération entreprises
$stmt = $pdo->prepare("SELECT * FROM entreprises $where ORDER BY nom ASC");
$stmt->execute($params);
$entreprises = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<title>Gestion des entreprises</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate mt-4">

<h3 class="mb-4">Gestion des entreprises partenaires</h3>

<!-- MESSAGES FLASH -->
<?php display_flash(); ?>

<!-- BARRE D'ACTIONS -->
<div class="d-flex justify-content-between mb-3">
    <form method="GET" class="d-flex">
        <input type="text" name="q" class="form-control me-2"
               placeholder="Rechercher une entreprise..."
               value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
        <button class="btn btn-primary">Rechercher</button>
    </form>

    <a href="nouvelle_entreprise.php" class="btn btn-success">Ajouter une entreprise</a>
</div>

<!-- TABLEAU -->
<table class="table table-bordered table-hover">
<thead class="table-light">
<tr>
    <th>Nom</th>
    <th>Email</th>
    <th>Téléphone</th>
    <th>Adresse</th>
    <th>Actions</th>
</tr>
</thead>

<tbody>
<?php foreach ($entreprises as $ent): ?>
<tr>
    <td><?= htmlspecialchars($ent['nom']) ?></td>
    <td><?= htmlspecialchars($ent['email']) ?></td>
    <td><?= htmlspecialchars($ent['telephone']) ?></td>
    <td><?= htmlspecialchars($ent['adresse']) ?></td>

    <td>
        <a href="edit_entreprise.php?id=<?= $ent['id_ent'] ?>" class="btn btn-sm btn-warning">Modifier</a>

        <a href="supprimer_entreprise.php?id=<?= $ent['id_ent'] ?>" 
           onclick="return confirm('Supprimer cette entreprise ?')"
           class="btn btn-sm btn-danger">Supprimer</a>
    </td>
</tr>
<?php endforeach; ?>
</tbody>

</table>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
