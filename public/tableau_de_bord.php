<?php
require_once '../config/init.php';

Auth::requireRole(['etudiant']);

$pdo = Database::getInstance();
$id_user = Auth::id();

// =========================
// FILTRE PAR ANNÉE UNIVERSITAIRE
// =========================
$annee = $_GET['annee'] ?? '';

// Requête dynamique
$sql = "
    SELECT s.*, e.nom AS entreprise
    FROM stages s
    JOIN entreprises e ON s.id_ent = e.id_ent
    WHERE s.id_user = ?
";
$params = [$id_user];

if (!empty($annee)) {
    $sql .= " AND s.annee_univ = ?";
    $params[] = $annee;
}

$sql .= " ORDER BY s.date_demande DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);


// =========================
// TOUS LES DOCUMENTS EN UNE SEULE REQUÊTE ✅
/* Optimisation forte */
$docsStmt = $pdo->prepare("
    SELECT * FROM documents
    WHERE id_stage IN (SELECT id_stage FROM stages WHERE id_user = ?)
");
$docsStmt->execute([$id_user]);

$documents = [];
foreach ($docsStmt->fetchAll(PDO::FETCH_ASSOC) as $doc) {
    $documents[$doc['id_stage']][] = $doc;
}


// =========================
// NOTIFICATIONS
// =========================
$notification = new Notification();
$notifications = $notification->unread($id_user);
$notif_count = $notification->countUnread($id_user);


// =========================
// PHOTO DE PROFIL
// =========================
$photo = Auth::user()['photo'] ?? 'default.png';
if (!file_exists("assets/uploads/$photo")) {
    $photo = 'default.png';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Tableau de bord Étudiant</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="container page-animate mt-4">

<!-- PROFIL -->
<a href="edit_profile.php" title="Modifier mon profil">
    <img src="assets/uploads/<?= htmlspecialchars($photo) ?>"
         width="90" height="90"
         class="rounded-circle mb-2 border shadow"
         style="object-fit:cover;">
</a>

<h3>Bienvenue <?= htmlspecialchars(Auth::user()['prenom']) ?></h3>

<p class="text-muted">
    Notifications :
    <span class="notif-count"><?= $notif_count ?></span>
</p>


<!-- 🔔 NOTIFICATIONS -->
<?php if ($notif_count > 0): ?>
<?php foreach ($notifications as $n): ?>
<div class="alert alert-info d-flex justify-content-between align-items-center shadow">
    <?= htmlspecialchars($n['message']) ?>
    <form method="POST" action="mark_read.php">
        <input type="hidden" name="id" value="<?= (int)$n['id_notif'] ?>">
        <button class="btn btn-sm btn-light">Marquer comme lu</button>
    </form>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="alert alert-success">✅ Aucune notification non lue.</div>
<?php endif; ?>


<!-- ACTIONS -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="demander_stage.php" class="btn btn-custom">+ Demander un stage</a>
    <a href="export_mes_stages_pdf.php" class="btn btn-danger">📄 Exporter en PDF</a>
</div>

<!-- FILTRE PAR ANNÉE -->
<form method="GET" class="row mb-3">
  <div class="col-md-4">
    <input type="text" name="annee"
           value="<?= htmlspecialchars($annee) ?>"
           class="form-control"
           placeholder="Année universitaire (ex : 2024-2025)">
  </div>
  <div class="col-md-3">
    <button class="btn btn-primary">Filtrer</button>
    <a href="tableau_de_bord.php" class="btn btn-secondary">Tout</a>
  </div>
</form>

<hr>

<h5>Mes demandes de stage</h5>

<?php if (empty($stages)): ?>
<div class="alert alert-warning">Aucune demande enregistrée.</div>
<?php else: ?>

<table class="table table-bordered table-hover align-middle">
<thead class="table-light">
<tr>
<th>Entreprise</th>
<th>Tuteur</th>
<th>Période</th>
<th>Statut</th>
<th>Décision</th>
<th>Documents</th>
<th>Action</th>
</tr>
</thead>
<tbody>

<?php foreach ($stages as $stage): ?>

<?php
// STATUT
$badge = 'bg-warning';
$etat = 'En attente';

if (($stage['statut'] ?? '') === 'accepte') {
    $badge = 'bg-success'; $etat = '✅ Accepté';
} elseif (($stage['statut'] ?? '') === 'refuse') {
    $badge = 'bg-danger'; $etat = '❌ Refusé';
}
?>

<tr>

<td><?= htmlspecialchars($stage['entreprise']) ?></td>
<td><?= htmlspecialchars($stage['tuteur']) ?></td>

<td>
<?= htmlspecialchars($stage['date_debut']) ?>
→
<?= htmlspecialchars($stage['date_fin']) ?>
</td>

<td>
<span class="badge <?= $badge ?>"><?= $etat ?></span>
</td>

<td>
<?= !empty($stage['commentaire_enseignant'])
    ? nl2br(htmlspecialchars($stage['commentaire_enseignant']))
    : "<span class='text-muted fst-italic'>—</span>" ?>
</td>


<td>
<?php if (empty($documents[$stage['id_stage']])): ?>
    <span class="text-muted">Aucun</span>
<?php else: ?>
    <?php foreach ($documents[$stage['id_stage']] as $doc): ?>
        <a href="telecharger_document.php?id=<?= (int)$doc['id_doc'] ?>"
           class="btn btn-sm btn-outline-secondary mb-1"
           target="_blank">
           <?= ucfirst(htmlspecialchars($doc['type'])) ?>
        </a><br>
        <a href="export_profil_pdf.php" class="btn btn-outline-secondary">📄 Exporter mon profil</a>
<a href="demander_stage.php" class="btn btn-custom">+ Demander un stage</a>

    <?php endforeach; ?>
<?php endif; ?>
</td>

<td>
<a href="suivre_stage.php?id_stage=<?= (int)$stage['id_stage'] ?>" 
   class="btn btn-sm btn-info">
   Suivre
</a>
</td>

</tr>

<?php endforeach; ?>

</tbody>
</table>

<?php endif; ?>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
