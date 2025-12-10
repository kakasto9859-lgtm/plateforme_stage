<?php
require_once '../config/init.php';
Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: stages_enseignant.php");
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Session invalide.');
    header("Location: stages_enseignant.php");
    exit;
}

$id_stage    = (int)($_POST['id_stage'] ?? 0);
$action      = $_POST['action'] ?? '';
$commentaire = trim($_POST['commentaire'] ?? '');
$id_ens      = Auth::id();

if (!$id_stage || !in_array($action, ['accepter','refuser'])) {
    set_flash('danger', 'Requête invalide.');
    header("Location: stages_enseignant.php");
    exit;
}

$statut = ($action === 'accepter') ? 'accepte' : 'refuse';

// Récup mail étudiant
$stmt = $pdo->prepare("
    SELECT s.*, u.email 
    FROM stages s
    JOIN users u ON u.id = s.id_user
    WHERE s.id_stage = ?
");
$stmt->execute([$id_stage]);
$stage = $stmt->fetch();

if (!$stage) {
    set_flash('danger','Stage introuvable.');
    header("Location: stages_enseignant.php");
    exit;
}

$stmt = $pdo->prepare("
    UPDATE stages
    SET statut = ?, commentaire_enseignant = ?, id_enseignant = ?, date_decision = NOW()
    WHERE id_stage = ?
");
$stmt->execute([$statut, $commentaire, $id_ens, $id_stage]);

// Email étudiant
if (!empty($stage['email'])) {
    $txtStatut = ($statut === 'accepte') ? "ACCEPTÉ" : "REFUSÉ";
    $msg = "
        <h3>Décision concernant votre demande de stage</h3>
        <p>Statut : <b>$txtStatut</b></p>
        <p>Commentaire de l'enseignant :</p>
        <p>" . nl2br(htmlspecialchars($commentaire)) . "</p>
    ";
    envoyerMail($stage['email'], "Décision sur votre demande de stage", $msg);
}

set_flash('success','Décision enregistrée.');
header("Location: stages_enseignant.php");
exit;
