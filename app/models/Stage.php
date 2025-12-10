<?php
class Stage {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function create($id_user, $id_ent, $tuteur, $debut, $fin, $obj, $annee) {
        $sql = "INSERT INTO stages(id_user,id_ent,tuteur,date_debut,date_fin,objectifs,annee_univ)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        return $this->pdo->prepare($sql)
                         ->execute([$id_user,$id_ent,$tuteur,$debut,$fin,$obj,$annee]);
    }

    public function getByStudent($id_user) {
        $stmt = $this->pdo->prepare("
            SELECT s.*, e.nom AS entreprise
            FROM stages s
            JOIN entreprises e ON s.id_ent=e.id_ent
            WHERE s.id_user=?
        ");
        $stmt->execute([$id_user]);
        return $stmt->fetchAll();
    }

    public function getAll() {
        return $this->pdo->query("
            SELECT s.*, u.nom, u.prenom, e.nom AS entreprise
            FROM stages s
            JOIN users u ON s.id_user=u.id_user
            JOIN entreprises e ON s.id_ent=e.id_ent
        ")->fetchAll();
    }

    public function updateEtat($id, $etat) {
        return $this->pdo->prepare("UPDATE stages SET etat=? WHERE id_stage=?")
                         ->execute([$etat,$id]);
    }

    public function find($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM stages WHERE id_stage=?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
