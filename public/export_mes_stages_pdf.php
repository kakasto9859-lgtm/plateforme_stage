<?php
require_once '../config/init.php';
require_once __DIR__ . '/../libs/dompdf/lib/Cpdf.php';

Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

/* =====================
   ID STAGE
===================== */
$id_stage = (int)($_GET['id_stage'] ?? 0);
if ($id_stage <= 0) die("ID de stage invalide");

/* =====================
   REQUÊTE CORRIGÉE
===================== */
$stmt = $pdo->prepare("
    SELECT s.*, 
           e.nom AS entreprise,
           u.nom AS nom_etud, u.prenom AS prenom_etud, u.email,
           ens.nom AS nom_ens, ens.prenom AS prenom_ens, ens.signature
    FROM stages s
    JOIN entreprises e ON e.id_ent = s.id_ent
    JOIN users u ON u.id_user = s.id_user
    LEFT JOIN users ens ON ens.id_user = s.id_enseignant
    WHERE s.id_stage = ?
");
$stmt->execute([$id_stage]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage || $stage['etat'] !== 'valide') {
    die("Stage introuvable ou non validé.");
}

/* =====================
   FONCTIONS UTILES
===================== */
function clean($str){ return utf8_decode(htmlspecialchars($str)); }
function formatDate($date){
    return date('d/m/Y', strtotime($date));
}

/* =====================
   PDF
===================== */
$pdf = new FPDF();
$pdf->AddPage();

// LOGO
$logo = __DIR__ . '/../assets/img/logo.png';
if (file_exists($logo)) {
    $pdf->Image($logo, 10, 10, 25);
}
$pdf->Ln(18);

// TITRE
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,"UNIVERSITE DE DOSSO",0,1,'C');

$pdf->SetFont('Arial','',11);
$pdf->Cell(0,7,"ATTESTATION DE STAGE",0,1,'C');
$pdf->Ln(6);

// ÉTUDIANT
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,7,"INFORMATIONS DE L'ETUDIANT",0,1);
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,6,"Nom et prenom : ".clean($stage['prenom_etud'])." ".clean($stage['nom_etud']),0,1);
$pdf->Cell(0,6,"Email : ".clean($stage['email']),0,1);
$pdf->Ln(4);

// STAGE
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,7,"INFORMATIONS SUR LE STAGE",0,1);
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,6,"Entreprise : ".clean($stage['entreprise']),0,1);
$pdf->Cell(0,6,"Annee universitaire : ".clean($stage['annee_univ']),0,1);
$pdf->Cell(0,6,"Periode : ".formatDate($stage['date_debut'])." au ".formatDate($stage['date_fin']),0,1);
$pdf->Ln(4);

// OBJECTIFS
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,7,"OBJECTIFS DU STAGE",0,1);
$pdf->SetFont('Arial','',11);
$pdf->MultiCell(0,6,clean($stage['objectifs']));
$pdf->Ln(4);

// COMMENTAIRE
if (!empty(trim($stage['commentaire_enseignant']))) {
    $pdf->SetFont('Arial','B',11);
    $pdf->Cell(0,7,"COMMENTAIRE DE L'ENSEIGNANT",0,1);
    $pdf->SetFont('Arial','',11);
    $pdf->MultiCell(0,6,clean($stage['commentaire_enseignant']));
    $pdf->Ln(6);
}

// VALIDATION
$pdf->SetFont('Arial','B',11);
$pdf->Cell(0,7,"VALIDATION",0,1);
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,6,"Enseignant : ".clean($stage['prenom_ens']." ".$stage['nom_ens']),0,1);
$pdf->Cell(0,6,"Date de validation : ".formatDate($stage['date_decision']),0,1);
$pdf->Ln(5);

// SIGNATURE
if (!empty($stage['signature'])) {
    $signature = __DIR__ . '/../assets/signatures/'.$stage['signature'];
    if (file_exists($signature)) {
        $pdf->Image($signature, 150, $pdf->GetY(), 35);
        $pdf->Ln(25);
    }
}

// CACHET
$cachet = __DIR__ . '/../assets/img/cachet.png';
if (file_exists($cachet)) {
    $pdf->Image($cachet, 20, 220, 45);
}

// FOOTER
$pdf->Ln(8);
$pdf->SetFont('Arial','I',9);
$pdf->Cell(0,8,"Document officiel - Plateforme des stages",0,1,'C');

// TELECHARGEMENT PDF
$pdf->Output("I", "attestation_stage_".$id_stage.".pdf");
exit;
