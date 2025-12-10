<?php
// app/helpers/Csrf.php

require_once __DIR__ . '/Session.php';

/**
 * Génère ou retourne le token CSRF
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Vérifier token CSRF
 */
function verify_csrf_token($token): bool {
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], (string) $token);
}
