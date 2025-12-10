<?php
require_once '../config/init.php';

// Dompdf
require_once __DIR__ . '/../libs/dompdf/autoload.inc.php';
use Dompdf\Dompdf;

// Sécurité
Auth::requireRole(['enseignant']);

// DB
$pdo = Database::getInstance();
$id_stage = (int)($_GET['id_stage'] ?? 0);

if ($id_stage <= 0) die("❌ ID invalide");

// ======================
// REQUÊTE
// ======================
$stmt = $pdo->prepare("
    SELECT s.*, u.nom, u.prenom, e.nom AS entreprise
    FROM stages s
    JOIN users u ON s.id_user = u.id_user
    JOIN entreprises e ON s.id_ent = e.id_ent
    WHERE s.id_stage = ?
");
$stmt->execute([$id_stage]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) die("❌ Stage introuvable");

// Sécurisation
$nomComplet = htmlspecialchars($data['prenom']." ".$data['nom']);
$entreprise = htmlspecialchars($data['entreprise']);
$objectifs = nl2br(htmlspecialchars($data['objectifs']));
$periode = htmlspecialchars($data['date_debut']." au ".$data['date_fin']);

// ======================
// HTML DU PDF
// ======================
$logo = "../assets/img/logo.png"; // ✅ mets ici ton logo

$html = "

<style>
body {
    font-family: DejaVu Sans, sans-serif;
    font-size:14px;
    margin:40px;
}
.header {
    text-align:center;
    border-bottom:2px solid #0D6EFD;
    padding-bottom:10px;
}
.logo {
    width:80px;
}
.title {
    margin-top:30px;
    text-align:center;
    font-size:20px;
    font-weight:bold;
    text-transform:uppercase;
}
.content {
    margin-top:30px;
    text-align:justify;
    line-height:1.8;
}
.signature {
    margin-top:60px;
    text-align:right;
    font-style:italic;
}
.footer {
    position:fixed;
    bottom:30px;
    left:40px;
    right:40px;
    text-align:center;
    font-size:10px;
    color:#555;
    border-top:1px solid #ccc;
    padding-top:5px;
}
</style>

<div class='header'>
    <img src='$logo' class='logo'><br>
    <b>UNIVERSITÉ DE DOSSO</b><br>
    <small>République du Niger</small>
</div>

<div class='title'>ATTESTATION DE STAGE</div>

<div class='content'>
    Nous attestons par la présente que <b>$nomComplet</b>, étudiant(e) de notre université,
    a effectué un stage académique au sein de l'entreprise <b>$entreprise</b>.
    <br><br>
    <b>Période :</b> $periode
    <br><br>
    <b>Objectifs du stage :</b><br>
    $objectifs
</div>

<div class='signature'>
    Fait à Dosso, le ".date('d/m/Y')."<br><br>
    Le Responsable pédagogique
</div>

<div class='footer'>
    Université de Dosso - Plateforme académique officielle
</div>
";

// ======================
// GÉNÉRATION PDF
// ======================
$dompdf = new Dompdf(['isRemoteEnabled' => true]);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("attestation_stage_$id_stage.pdf", ["Attachment"=>false]);
exit;
