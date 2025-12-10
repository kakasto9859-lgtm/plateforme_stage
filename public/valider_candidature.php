<?php
require_once '../config/init.php';
require_once '../app/models/Notification.php';

Auth::requireRole(['entreprise']);
$pdo = Database::getInstance();

/* ============================
   SÉCURITÉ CSRF
============================ */
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('danger', "Action non autorisée (CSRF).");
    header("Location: entreprise.php");
    exit;
}

/* ============================
   DONNÉES POST
============================ */
$id_stage = (int)($_POST['id_stage'] ?? 0);
$action   = $_POST['action'] ?? '';
$user     = Auth::user();
$id_ent   = $user['id_ent'] ?? 0;

/* ============================
   VALIDATION
============================ */
if (!$id_stage || !in_array($action, ['valide', 'refuse'], true)) {
    set_flash('danger', "Requête invalide.");
    header("Location: entreprise.php");
    exit;
}

/* ============================
   VÉRIFIER QUE LE STAGE
   APPARTIENT À CETTE ENTREPRISE
============================ */
$stmt = $pdo->prepare("
    SELECT id_user, id_ent
    FROM stages
    WHERE id_stage = ?
");
$stmt->execute([$id_stage]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage || $stage['id_ent'] != $id_ent) {
    set_flash('danger', "Accès refusé.");
    header("Location: entreprise.php");
    exit;
}

/* ============================
   MISE A JOUR STATUT
============================ */
$pdo->prepare("
    UPDATE stages
    SET etat = ?
    WHERE id_stage = ?
")->execute([$action, $id_stage]);

/* ============================
   NOTIFICATION ÉTUDIANT
============================ */
$message = ($action === 'valide')
    ? "✅ Votre demande de stage a été ACCEPTÉE par l'entreprise."
    : "❌ Votre demande de stage a été REFUSÉE par l'entreprise.";

Notification::create($stage['id_user'], $message);

/* ============================
   MESSAGE SUCCÈS
============================ */
set_flash('success', "Décision enregistrée avec succès.");
header("Location: entreprise.php");
exit;
