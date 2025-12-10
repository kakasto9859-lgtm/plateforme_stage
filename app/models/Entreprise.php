<?php
class Entreprise {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function all() {
        return $this->pdo->query("SELECT * FROM entreprises")->fetchAll();
    }

    public function create($nom, $adresse, $email, $tel) {
        $sql = "INSERT INTO entreprises(nom,adresse,email,telephone)
                VALUES (?,?,?,?)";
        return $this->pdo->prepare($sql)->execute([$nom,$adresse,$email,$tel]);
    }

    public function delete($id) {
        return $this->pdo
            ->prepare("DELETE FROM entreprises WHERE id_ent=?")
            ->execute([$id]);
    }
}
