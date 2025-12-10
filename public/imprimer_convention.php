<?php
require_once '../config/init.php';
require_once '../libs/fpdf.php';

Auth::requireRole(['enseignant','admin']);
$pdo = Database::getInstance();

$id_stage = (int)($_GET['id_stage'] ?? 0);

// Récup stage
$stmt = $pdo->prepare("
    SELECT s.*, e.nom AS entreprise, u.nom AS nom_etud, u.prenom AS prenom_etud
    FROM stages s
    JOIN entreprises e ON e.id_ent = s.id_ent
    JOIN users u       ON u.id = s.id_user
    WHERE s.id_stage = ?
");
$stmt->execute([$id_stage]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage) {
    die("Stage introuvable.");
}

// Vérifier si une convention PDF a été uploadée
$docs = $pdo->prepare("SELECT * FROM documents WHERE id_stage = ? AND type = 'convention' LIMIT 1");
$docs->execute([$id_stage]);
$convention = $docs->fetch(PDO::FETCH_ASSOC);

if ($convention) {
    // On sert directement le PDF uploadé
    $path = __DIR__."/assets/uploads/".$convention['nom_fichier'];
    if (!file_exists($path)) {
        die("Fichier convention introuvable sur le serveur.");
    }
    header("Content-Type: application/pdf");
    header("Content-Disposition: inline; filename=\"".$convention['nom_fichier']."\"");
    readfile($path);
    exit;
}

// Sinon : générer une convention simple
$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,10,utf8_decode("Convention de stage"),0,1,'C');
$pdf->Ln(5);

$pdf->SetFont('Arial','',11);
$pdf->MultiCell(0,6,utf8_decode("
Entre les soussignés :

- L'Université de Dosso, représentée par l'enseignant référent.
- L'entreprise : ".$stage['entreprise']."
- L'étudiant : ".$stage['prenom_etud']." ".$stage['nom_etud']."

Il est convenu ce qui suit :

L'étudiant effectuera un stage au sein de l'entreprise susmentionnée pour la période du ".$stage['date_debut']." au ".$stage['date_fin'].".

Les objectifs pédagogiques sont les suivants :
".$stage['objectifs']."

Fait à Dosso, le ".date('d/m/Y').".
"));
$pdf->Ln(10);

$pdf->Cell(0,6,utf8_decode("Signature de l'étudiant"),0,1);
$pdf->Ln(15);
$pdf->Cell(0,6,utf8_decode("Signature de l'entreprise"),0,1);
$pdf->Ln(15);
$pdf->Cell(0,6,utf8_decode("Signature de l'enseignant"),0,1);

$pdf->Output("I","convention_stage_".$id_stage.".pdf");
exit;
