<?php
/**
 * Auth.php
 * Gestion complète de l'authentification
 */

class Auth {

    /**
     * CONNEXION
     */
    public static function login(string $email, string $password): bool
    {
        $pdo = Database::getInstance();

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) return false;

        if (!password_verify($password, $user['mot_de_passe'])) return false;

        // Sécuriser la session
        session_regenerate_id(true);

        // Enregistrer l'utilisateur dans la session
        $_SESSION['user'] = [
            'id_user'   => $user['id_user'],
            'nom'       => $user['nom'],
            'prenom'    => $user['prenom'],
            'email'     => $user['email'],
            'role'      => $user['role'],
            'is_active' => $user['is_active'] ?? 1
        ];

        return true;
    }

    /**
     * DÉCONNEXION
     */
    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }

        session_destroy();
    }

    /**
     * EST CONNECTÉ ?
     */
    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    /**
     * DONNÉES UTILISATEUR
     */
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    /**
     * ID USER
     */
    public static function id(): ?int
    {
        return $_SESSION['user']['id_user'] ?? null;
    }

    /**
     * ROLE USER
     */
    public static function role(): ?string
    {
        return $_SESSION['user']['role'] ?? null;
    }

    /**
     * États de rôle
     */
    public static function isEtudiant(): bool
    {
        return self::role() === 'etudiant';
    }

    public static function isEntreprise(): bool
    {
        return self::role() === 'entreprise';
    }

    public static function isEnseignant(): bool
    {
        return self::role() === 'enseignant';
    }

    /**
     * AUTHORIZATIONS
     */
    public static function requireRole(array $roles): void
    {
        if (!self::check()) {
            header("Location: login.php");
            exit;
        }

        if (!in_array(self::role(), $roles)) {
            set_flash('danger', 'Accès interdit.');
            header("Location: index.php");
            exit;
        }
    }

    /**
     * UTILITAIRE : Est actif ?
     */
    public static function isActive(): bool
    {
        return !empty($_SESSION['user']['is_active']);
    }

}
