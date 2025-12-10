<?php
require_once '../config/init.php';

Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

$id_stage = (int)($_GET['id_stage'] ?? 0);
if ($id_stage <= 0) {
    set_flash('danger', 'ID stage invalide.');
    header('Location: admin_dashboard.php');
    exit;
}

/* =========================
   TRAITEMENT DE LA DÉCISION
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Erreur CSRF.');
        header("Location: voir_stage.php?id_stage=$id_stage");
        exit;
    }

    $action = $_POST['action'] ?? '';
    $commentaire = trim($_POST['commentaire'] ?? '');
    $id_enseignant = Auth::id();

    if (!in_array($action, ['accepte','refuse'])) {
        set_flash('danger', 'Action invalide.');
        header("Location: voir_stage.php?id_stage=$id_stage");
        exit;
    }

    // ✅ Mise à jour du stage
    $stmt = $pdo->prepare("
        UPDATE stages
        SET statut = ?,
            commentaire_enseignant = ?,
            id_enseignant = ?,
            date_decision = NOW()
        WHERE id_stage = ?
    ");
    $stmt->execute([$action, $commentaire, $id_enseignant, $id_stage]);

    // ✅ Notification étudiant (si système présent)
    if (class_exists('Notification')) {

        $stmt = $pdo->prepare("SELECT id_user FROM stages WHERE id_stage=?");
        $stmt->execute([$id_stage]);
        $id_user = (int) $stmt->fetchColumn();

        $notification = new Notification();
        $msg = $action === 'accepte'
            ? "✅ Votre demande de stage a été ACCEPTÉE."
            : "❌ Votre demande de stage a été REFUSÉE.";

        if (!empty($commentaire)) {
            $msg .= "\nCommentaire : ".$commentaire;
        }

        $notification->send($id_user, $msg);
    }

    set_flash('success', 'Décision enregistrée avec succès.');
    header('Location: admin_dashboard.php');
    exit;
}

/* =========================
   DONNÉES DU STAGE
========================= */
$stmt = $pdo->prepare("
    SELECT s.*, 
           u.nom AS nom_etud, u.prenom AS prenom_etud, u.email,
           e.nom AS entreprise,
           ens.nom AS nom_ens, ens.prenom AS prenom_ens
    FROM stages s
    JOIN users u ON s.id_user = u.id_user
    JOIN entreprises e ON s.id_ent = e.id_ent
    LEFT JOIN users ens ON s.id_enseignant = ens.id_user
    WHERE s.id_stage = ?
");
$stmt->execute([$id_stage]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage) {
    set_flash('danger', 'Stage introuvable.');
    header('Location: admin_dashboard.php');
    exit;
}

// ✅ Documents
$docs = $pdo->prepare("SELECT * FROM documents WHERE id_stage=?");
$docs->execute([$id_stage]);
$documents = $docs->fetchAll(PDO::FETCH_ASSOC);

// ✅ Badge couleur
function badge_status(?string $s): string {
    return match($s) {
        'accepte' => 'bg-success',
        'refuse'  => 'bg-danger',
        default   => 'bg-warning'
    };
}

$libelle = match($stage['statut']) {
    'accepte' => 'Accepté',
    'refuse'  => 'Refusé',
    default   => 'En attente'
};
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Détails du stage</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container mt-4">

<a href="admin_dashboard.php" class="btn btn-secondary mb-3">← Retour</a>

<?php display_flash(); ?>

<div class="card shadow-sm">
<div class="card-body">

<h4 class="mb-3">Détails du stage</h4>

<table class="table table-bordered">

<tr><th>Étudiant</th><td><?= htmlspecialchars($stage['prenom_etud'].' '.$stage['nom_etud']) ?></td></tr>
<tr><th>Email</th><td><?= htmlspecialchars($stage['email']) ?></td></tr>
<tr><th>Entreprise</th><td><?= htmlspecialchars($stage['entreprise']) ?></td></tr>
<tr><th>Tuteur</th><td><?= htmlspecialchars($stage['tuteur']) ?></td></tr>
<tr><th>Période</th><td><?= htmlspecialchars($stage['date_debut'].' → '.$stage['date_fin']) ?></td></tr>
<tr><th>Année universitaire</th><td><?= htmlspecialchars($stage['annee_univ']) ?></td></tr>
<tr><th>Objectifs</th><td><?= nl2br(htmlspecialchars($stage['objectifs'])) ?></td></tr>
<tr>
    <th>Statut</th>
    <td><span class="badge <?= badge_status($stage['statut']) ?>"><?= $libelle ?></span></td>
</tr>

<?php if (!empty($stage['commentaire_enseignant'])): ?>
<tr><th>Commentaire enseignant</th>
<td><?= nl2br(htmlspecialchars($stage['commentaire_enseignant'])) ?></td></tr>
<?php endif; ?>

<?php if (!empty($stage['date_decision'])): ?>
<tr><th>Date décision</th><td><?= htmlspecialchars($stage['date_decision']) ?></td></tr>
<?php endif; ?>

<?php if (!empty($stage['prenom_ens'])): ?>
<tr><th>Enseignant</th>
<td><?= htmlspecialchars($stage['prenom_ens'].' '.$stage['nom_ens']) ?></td></tr>
<?php endif; ?>

</table>

<h5 class="mt-4">Documents</h5>

<?php if (empty($documents)): ?>
  <p class="text-muted">Aucun document fourni.</p>
<?php else: ?>
  <?php foreach ($documents as $doc): ?>
    <a target="_blank"
       href="telecharger_document.php?id=<?= (int)$doc['id_doc'] ?>"
       class="btn btn-outline-secondary btn-sm mb-1">
       <?= ucfirst(htmlspecialchars($doc['type'])) ?>
    </a>
  <?php endforeach; ?>
<?php endif; ?>

<?php if ($stage['statut'] === 'en_attente' || empty($stage['statut'])): ?>
<hr>

<h5>Prendre une décision</h5>

<form method="POST">
  <input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">
  <textarea name="commentaire" rows="3" class="form-control mb-3" placeholder="Commentaire facultatif"></textarea>

  <button name="action" value="accepte" class="btn btn-success">✅ Accepter</button>
  <button name="action" value="refuse"  class="btn btn-danger">❌ Refuser</button>
</form>
<?php endif; ?>

</div>
</div>

</div>

<script src="assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>
