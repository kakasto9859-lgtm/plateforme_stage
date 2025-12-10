<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Session.php';

class AuthController {

    public function login($email, $password) {
        $user = new User();
        $data = $user->getByEmail($email);

        if($data && password_verify($password, $data['mot_de_passe'])) {

            session_regenerate_id(true);

            $_SESSION['user'] = [
                'id_user' => $data['id_user'],
                'nom' => $data['nom'],
                'prenom' => $data['prenom'],
                'email' => $data['email'],
                'role' => $data['role']
            ];

            return true;
        }
        return false;
    }

    public function register($nom, $prenom, $email, $password, $role) {
        $user = new User();
        return $user->create($nom, $prenom, $email, $password, $role);
    }

    public function logout() {
        // destruction session
        session_destroy();
        $_SESSION = [];
    }
}
