<?php
require_once '../config/init.php';
Auth::requireRole(['etudiant']);
$pdo = Database::getInstance();

$id_user = Auth::id();

$stmt = $pdo->prepare("
    SELECT s.*, e.nom AS nom_entreprise
    FROM stages s
    JOIN entreprises e ON e.id_ent = s.id_ent
    WHERE s.id_user = ?
    ORDER BY s.date_demande DESC
");
$stmt->execute([$id_user]);
$stages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mes demandes de stage</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<?php include 'partials/navbar_etudiant.php'; ?>

<div class="container mt-4">
    <h3 class="mb-3">Historique de mes demandes de stage</h3>
    <?php display_flash(); ?>

    <table class="table table-bordered table-striped">
        <thead class="table-light">
            <tr>
                <th>Entreprise</th>
                <th>Année univ.</th>
                <th>Période</th>
                <th>Statut</th>
                <th>Décision</th>
            </tr>
        </thead>
        <tbody>
        <?php if(empty($stages)): ?>
            <tr><td colspan="5" class="text-center">Aucune demande pour le moment.</td></tr>
        <?php else: ?>
            <?php foreach($stages as $st): ?>
                <tr>
                    <td><?= htmlspecialchars($st['nom_entreprise']) ?></td>
                    <td><?= htmlspecialchars($st['annee_univ']) ?></td>
                    <td><?= htmlspecialchars($st['date_debut']) ?> → <?= htmlspecialchars($st['date_fin']) ?></td>
                    <td>
                        <?php if($st['statut'] === 'en_attente'): ?>
                            <span class="badge bg-warning text-dark">En attente</span>
                        <?php elseif($st['statut'] === 'accepte'): ?>
                            <span class="badge bg-success">Accepté</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Refusé</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if($st['commentaire_enseignant']): ?>
                            <?= nl2br(htmlspecialchars($st['commentaire_enseignant'])) ?>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>
