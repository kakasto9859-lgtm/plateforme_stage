<?php
require_once __DIR__ . '/../models/Stage.php';
require_once __DIR__ . '/../models/Document.php';
require_once __DIR__ . '/../models/Notification.php';

class StudentController {

    public function demanderStage($data) {
        $stage = new Stage();
        return $stage->create(
            $data['id_user'],
            $data['id_ent'],
            $data['tuteur'],
            $data['date_debut'],
            $data['date_fin'],
            $data['objectifs'],
            $data['annee_univ']
        );
    }

    public function uploadDocument($id_stage, $nom, $type) {
        $doc = new Document();
        return $doc->create($id_stage, $nom, $type);
    }

    public function getStages($id_user) {
        $stage = new Stage();
        return $stage->getByStudent($id_user);
    }

    public function getDocuments($id_stage) {
        $doc = new Document();
        return $doc->getByStage($id_stage);
    }
}
