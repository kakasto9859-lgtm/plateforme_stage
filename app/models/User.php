<?php
class User {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    public function create($nom, $prenom, $email, $password, $role) {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $sql = "INSERT INTO users(nom, prenom, email, mot_de_passe, role)
                VALUES (?, ?, ?, ?, ?)";

        return $this->pdo->prepare($sql)
                         ->execute([$nom, $prenom, $email, $hash, $role]);
    }

    public function getByEmail($email) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM users WHERE id_user = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function allStudents() {
        return $this->pdo->query("SELECT * FROM users WHERE role='etudiant'")->fetchAll();
    }

    public function delete($id) {
        return $this->pdo->prepare("DELETE FROM users WHERE id_user=?")->execute([$id]);
    }
}
