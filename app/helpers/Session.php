<?php
// app/helpers/Session.php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Ajouter un message flash
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'][$type][] = $message;
}

/**
 * Afficher les messages flash
 */
function display_flash(): void {
    if (!empty($_SESSION['flash'])) {

        foreach ($_SESSION['flash'] as $type => $messages) {

            $class = match ($type) {
                'success' => 'alert-success',
                'danger'  => 'alert-danger',
                'warning' => 'alert-warning',
                default   => 'alert-info'
            };

            foreach ($messages as $message) {
                echo '<div class="alert '.$class.' alert-dismissible fade show" role="alert">'
                     . htmlspecialchars($message) .
                     '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                     </div>';
            }
        }
        unset($_SESSION['flash']);
    }
}

/**
 * Vérifie si un utilisateur est connecté
 */
function session_user(): ?array {
    return $_SESSION['user'] ?? null;
}
