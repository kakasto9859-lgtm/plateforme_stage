<?php
// ==========================
// INITIALISATION GLOBALE
// ==========================

// Configuration
require_once __DIR__ . '/config.php';

// Base de données
require_once __DIR__ . '/Database.php';

// Sessions & Sécurité
require_once __DIR__ . '/../app/helpers/Session.php';
require_once __DIR__ . '/../app/helpers/Csrf.php';
require_once __DIR__ . '/../app/helpers/Auth.php';

// ==========================
// AUTOLOAD MODELS + SERVICES + CONTROLLERS
// ==========================
spl_autoload_register(function ($class) {

    $paths = [
        __DIR__ . '/../app/models/',
        __DIR__ . '/../app/services/',
        __DIR__ . '/../app/controllers/'
    ];

    foreach ($paths as $path) {
        $file = $path . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }
});

// ==========================
// Démarrage session si pas démarrée
// ==========================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
