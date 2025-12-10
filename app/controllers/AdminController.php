<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Entreprise.php';
require_once __DIR__ . '/../models/Stage.php';
require_once __DIR__ . '/../models/Notification.php';

class AdminController {

    public function allEtudiants() {
        $user = new User();
        return $user->allStudents();
    }

    public function allEntreprises() {
        $ent = new Entreprise();
        return $ent->all();
    }

    public function deleteEtudiant($id) {
        $user = new User();
        return $user->delete($id);
    }

    public function deleteEntreprise($id) {
        $ent = new Entreprise();
        return $ent->delete($id);
    }

    public function validateStage($id_stage, $etat) {

        $stage = new Stage();
        $stage->updateEtat($id_stage, $etat);

        // notifier étudiant
        $pdo = Database::getInstance();
        $stmt = $pdo->prepare("SELECT id_user FROM stages WHERE id_stage=?");
        $stmt->execute([$id_stage]);
        $row = $stmt->fetch();

        $message = "L'administration a $etat votre demande de stage.";
        $notif = new Notification();
        $notif->create($row['id_user'], $message);
    }

    public function getAllStages() {
        $stage = new Stage();
        return $stage->getAll();
    }
}
