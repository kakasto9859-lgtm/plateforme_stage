<?php
require_once '../config/init.php';

// Dompdf
require_once dirname(__DIR__) . '/vendor/autoload.php';
use Dompdf\Dompdf;

// Sécurité
Auth::requireRole(['enseignant','admin']);

// DB
$pdo = Database::getInstance();

// Année universitaire (filtre optionnel)
$annee = $_GET['annee'] ?? '';

// ============================
// REQUÊTE SQL
// ============================
$sql = "
    SELECT nom, prenom, matricule, filiere, email
    FROM users
    WHERE role = 'etudiant'
";

$params = [];

if (!empty($annee)) {
    $sql .= " AND annee_univ = ?";
    $params[] = $annee;
}

$sql .= " ORDER BY nom, prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ============================
// TITRE
// ============================
$titre = empty($annee)
    ? "LISTE DES ÉTUDIANTS"
    : "LISTE DES ÉTUDIANTS - $annee";

// ============================
// LOGO
// ============================
$logoPath = realpath(__DIR__ . "/assets/img/logo.png");

// ============================
// HTML PDF
// ============================
$html = "
<style>
body {
    font-family: DejaVu Sans, sans-serif;
    font-size: 11px;
    margin: 30px;
}
.header {
    text-align:center;
    border-bottom:2px solid #0D6EFD;
    padding-bottom:10px;
}
.logo {
    width:70px;
}
h2 {
    margin-top:20px;
    text-align:center;
    color:#0D6EFD;
}
table {
    width:100%;
    border-collapse: collapse;
    margin-top:15px;
}
th, td {
    border:1px solid #333;
    padding:6px;
    text-align:center;
}
th {
    background:#f1f5fd;
}
.footer {
    position: fixed;
    bottom: 15px;
    left: 30px;
    right: 30px;
    text-align: right;
    font-size: 9px;
    color: #444;
}
</style>

<div class='header'>
    <img src='$logoPath' class='logo'><br>
    <b>UNIVERSITÉ DE DOSSO</b><br>
    <small>République du Niger</small>
</div>

<h2>$titre</h2>

<table>
<tr>
<th>#</th>
<th>Nom</th>
<th>Prénom</th>
<th>Matricule</th>
<th>Filière</th>
<th>Email</th>
</tr>
";

$i = 1;
foreach ($etudiants as $e) {
    $html .= "
    <tr>
        <td>".$i++."</td>
        <td>".htmlspecialchars($e['nom'] ?? '', ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars($e['prenom'] ?? '', ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars($e['matricule'] ?? '', ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars($e['filiere'] ?? '', ENT_QUOTES, 'UTF-8')."</td>
        <td>".htmlspecialchars($e['email'] ?? '', ENT_QUOTES, 'UTF-8')."</td>
    </tr>";
}

$html .= "
</table>

<div class='footer'>
    Généré le ".date('d/m/Y H:i')."
</div>
";

// ============================
// GÉNÉRATION PDF
// ============================
$dompdf = new Dompdf(['isRemoteEnabled' => true]);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// Numéros de page
$canvas = $dompdf->getCanvas();
$canvas->page_text(500, 820, "Page {PAGE_NUM} / {PAGE_COUNT}", null, 8, [0,0,0]);

// Affichage navigateur
$nomFichier = empty($annee) ? "etudiants.pdf" : "etudiants_$annee.pdf";
$dompdf->stream($nomFichier, ["Attachment" => false]);
exit;
