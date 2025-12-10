<?php
require_once '../config/init.php';
Auth::requireRole(['enseignant','admin']); // ou aussi 'etudiant' si besoin
$pdo = Database::getInstance();

$id_doc = (int)($_GET['id'] ?? 0);

$stmt = $pdo->prepare("SELECT * FROM documents WHERE id_doc = ?");
$stmt->execute([$id_doc]);
$doc = $stmt->fetch();

if (!$doc) {
    set_flash('danger','Document introuvable.');
    header("Location: tableau_de_bord.php");
    exit;
}

$path = __DIR__ . "/assets/uploads/" . $doc['nom_fichier'];

if (!file_exists($path)) {
    set_flash('danger','Fichier manquant sur le serveur.');
    header("Location: tableau_de_bord.php");
    exit;
}

header("Content-Type: application/pdf");
header("Content-Disposition: inline; filename=\"" . basename($doc['nom_fichier']) . "\"");
header("Content-Length: " . filesize($path));
readfile($path);
exit;
