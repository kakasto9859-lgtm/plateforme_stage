<?php
class Document {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function create($id_stage, $nom, $type) {
        $sql="INSERT INTO documents(id_stage,nom_fichier,type) VALUES(?,?,?)";
        return $this->pdo->prepare($sql)->execute([$id_stage, $nom, $type]);
    }

    public function getByStage($id_stage) {
        $stmt = $this->pdo->prepare("SELECT * FROM documents WHERE id_stage=?");
        $stmt->execute([$id_stage]);
        return $stmt->fetchAll();
    }
}
