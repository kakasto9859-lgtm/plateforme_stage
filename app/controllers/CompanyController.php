<?php
require_once __DIR__ . '/../models/Stage.php';
require_once __DIR__ . '/../models/Notification.php';

class CompanyController {

    public function getCandidatures($id_ent) {
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("
            SELECT s.*, u.nom, u.prenom
            FROM stages s
            JOIN users u ON s.id_user=u.id_user
            WHERE s.id_ent=?
        ");
        $stmt->execute([$id_ent]);
        return $stmt->fetchAll();
    }

    public function decision($id_stage, $etat) {
        $stage = new Stage();
        $stage->updateEtat($id_stage, $etat);

        // récupérer étudiant
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT id_user FROM stages WHERE id_stage=?");
        $stmt->execute([$id_stage]);
        $row = $stmt->fetch();

        $msg = $etat == 'valide'
            ? "Votre stage a été validé par l'entreprise."
            : "Votre stage a été refusé par l'entreprise.";

        $notif = new Notification();
        $notif->create($row['id_user'], $msg);
    }
}
