<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../models/Stage.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Entreprise.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfService {

    public static function attestation(int $id_stage): void {

        $pdo = Database::getInstance();

        // récupérer données complètes
        $stmt = $pdo->prepare("
            SELECT s.*, u.nom, u.prenom, e.nom AS entreprise
            FROM stages s
            JOIN users u ON s.id_user = u.id_user
            JOIN entreprises e ON s.id_ent = e.id_ent
            WHERE id_stage=?
        ");
        $stmt->execute([$id_stage]);
        $data = $stmt->fetch();

        if (!$data) {
            die("Stage introuvable.");
        }

        $html = "
        <style>
            body { font-family: DejaVu Sans; font-size: 12px; }
            h1 { text-align: center; }
        </style>

        <h1>ATTESTATION DE STAGE</h1>
        <p>Nous attestons que <strong>{$data['prenom']} {$data['nom']}</strong>
        a effectué un stage au sein de l’entreprise
        <strong>{$data['entreprise']}</strong></p>

        <p>Période : du {$data['date_debut']} au {$data['date_fin']}</p>
        <p>Objectifs : {$data['objectifs']}</p>

        <p style='text-align:right; margin-top:50px'>
        Fait le ".date('d/m/Y')."
        </p>
        ";

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');

        $pdf = new Dompdf($options);
        $pdf->loadHtml($html);
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();
        $pdf->stream("attestation_stage_{$id_stage}.pdf", ["Attachment" => 0]);
    }
}
