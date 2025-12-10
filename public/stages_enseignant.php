<?php
require_once '../config/init.php';
Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

$stmt = $pdo->query("
    SELECT s.*, e.nom AS nom_entreprise, u.nom AS nom_etud, u.prenom AS prenom_etud
    FROM stages s
    JOIN entreprises e ON e.id_ent = s.id_ent
    JOIN users u ON u.id = s.id_user
    ORDER BY s.date_demande DESC
");
$stages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Validation des stages</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
</head>
<body>

<?php include 'partials/navbar_enseignant.php'; ?>

<div class="container mt-4">
    <h3>Validation des demandes de stage</h3>

    <table class="table table-bordered table-striped">
        <thead class="table-light">
            <tr>
                <th>Étudiant</th>
                <th>Entreprise</th>
                <th>Année</th>
                <th>Période</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach($stages as $st): ?>
            <tr>
                <td><?= htmlspecialchars($st['prenom_etud']." ".$st['nom_etud']) ?></td>
                <td><?= htmlspecialchars($st['nom_entreprise']) ?></td>
                <td><?= htmlspecialchars($st['annee_univ']) ?></td>
                <td><?= htmlspecialchars($st['date_debut']) ?> → <?= htmlspecialchars($st['date_fin']) ?></td>
                <td><?= htmlspecialchars($st['statut']) ?></td>
                <td>
                    <a href="voir_stage.php?id=<?= $st['id_stage'] ?>" class="btn btn-sm btn-info">Détails</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

</body>
</html>
