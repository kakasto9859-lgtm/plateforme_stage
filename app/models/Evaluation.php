<?php
class Evaluation {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function create($id_stage, $note, $commentaire) {
        $sql = "INSERT INTO evaluations(id_stage,note,commentaire)
                VALUES (?,?,?)";
        return $this->pdo->prepare($sql)
                         ->execute([$id_stage,$note,$commentaire]);
    }

    public function getByStage($id_stage) {
        $stmt = $this->pdo->prepare("SELECT * FROM evaluations WHERE id_stage=?");
        $stmt->execute([$id_stage]);
        return $stmt->fetch();
    }
}
