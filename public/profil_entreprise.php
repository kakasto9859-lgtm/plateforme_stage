<?php
require_once '../config/init.php';

Auth::requireRole(['entreprise']);
$pdo = Database::getInstance();
$id_user = Auth::id();

$stmt = $pdo->prepare("
    SELECT e.*
    FROM entreprises e
    JOIN users u ON u.id_user = e.id_user
    WHERE u.id_user = ?
");
$stmt->execute([$id_user]);
$ent = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Profil Entreprise</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate mt-4">
<div class="box col-md-7 mx-auto">

<h3>Profil Entreprise</h3>

<?php if($ent): ?>
  <p><b>Nom :</b> <?= htmlspecialchars($ent['nom']) ?></p>
  <p><b>Adresse :</b> <?= htmlspecialchars($ent['adresse']) ?></p>
  <p><b>Email :</b> <?= htmlspecialchars($ent['email']) ?></p>
  <p><b>Téléphone :</b> <?= htmlspecialchars($ent['telephone']) ?></p>
<?php else: ?>
  <div class="alert alert-warning">Aucune entreprise liée à ce compte.</div>
<?php endif; ?>

</div>
</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
