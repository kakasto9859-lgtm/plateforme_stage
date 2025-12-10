<?php
require_once '../config/init.php';

// DomPDF via Composer (recommandé)
require_once dirname(__DIR__) . '/vendor/autoload.php';
use Dompdf\Dompdf;
use Dompdf\Options;

// Sécurité : réservé aux enseignants / admin
Auth::requireRole(['enseignant','admin']);

$pdo = Database::getInstance();

// ID du stage
$id_stage = (int)($_GET['id_stage'] ?? 0);

if ($id_stage <= 0) {
    die("ID de stage invalide.");
}

// =============================
// RÉCUPÉRATION DES DONNÉES
// =============================
$stmt = $pdo->prepare("
    SELECT s.*,
           u.nom, u.prenom, u.matricule,
           e.nom AS entreprise,
           ens.nom AS nom_ens, ens.prenom AS prenom_ens
    FROM stages s
    JOIN users u ON s.id_user = u.id_user
    JOIN entreprises e ON s.id_ent = e.id_ent
    LEFT JOIN users ens ON s.id_enseignant = ens.id_user
    WHERE s.id_stage = ? AND s.statut = 'accepte'
");
$stmt->execute([$id_stage]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("Stage introuvable ou non validé.");
}

// =================================================
// CONFIGURATION DOMPDF
// =================================================
$options = new Options();
$options->set('isRemoteEnabled', true);
$dompdf = new Dompdf($options);

// =================================================
// CHEMIN DU LOGO
// =================================================
$logo = dirname(__DIR__).'/public/assets/img/logo.png'; // absolute path
$logoBase64 = '';

if (file_exists($logo)) {
    $type = pathinfo($logo, PATHINFO_EXTENSION);
    $dataImg = file_get_contents($logo);
    $logoBase64 = 'data:image/'.$type.';base64,'.base64_encode($dataImg);
}

// =================================================
// CONTENU PDF
// =================================================
$html = "
<style>
body{
    font-family: DejaVu Sans, sans-serif;
    margin: 40px;
    line-height: 1.6;
}
.header{
    text-align: center;
}
.header img{
    width: 80px;
}
.header h2{
    margin: 10px 0 0;
    color: #0d6efd;
}
hr{
    margin: 15px 0;
}
.content{
    margin-top: 30px;
}
.footer{
    position: fixed;
    bottom: 50px;
    right: 40px;
    text-align: right;
}
.signature{
    margin-top:60px;
}
</style>

<div class='header'>
    <img src='$logoBase64'><br>
    <b>UNIVERSITÉ DE DOSSO</b><br>
    <small>République du Niger</small>
    <hr>
    <h2>ATTESTATION DE STAGE</h2>
</div>

<div class='content'>
<p>
Nous soussignés, <b>Université de Dosso</b>, attestons que :
</p>

<p>
<b>".htmlspecialchars($data['prenom'])." ".htmlspecialchars($data['nom'])."</b><br>
Matricule : <b>".htmlspecialchars($data['matricule'])."</b>
</p>

<p>
a effectué un stage académique au sein de l'entreprise :
</p>

<p><b>".htmlspecialchars($data['entreprise'])."</b></p>

<p>
Période du <b>".$data['date_debut']."</b> au <b>".$data['date_fin']."</b><br>
Objectif : ".nl2br(htmlspecialchars($data['objectifs']))."
</p>

<p>
La présente attestation est délivrée pour servir et valoir ce que de droit.
</p>
</div>

<div class='footer'>
Fait à Dosso, le ".date('d/m/Y')."<br>

<div class='signature'>
<b>".htmlspecialchars($data['prenom_ens'])." ".htmlspecialchars($data['nom_ens'])."</b><br>
Enseignant responsable
</div>
</div>
";

// =================================================
// GÉNÉRATION DU PDF
// =================================================
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Numérotation pages
$canvas = $dompdf->getCanvas();
$canvas->page_text(520, 820, "Page {PAGE_NUM} / {PAGE_COUNT}", null, 9, [0,0,0]);

// Téléchargement navigateur
$dompdf->stream("attestation_stage_$id_stage.pdf", ["Attachment" => 0]);
exit;
