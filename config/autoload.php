<?php
/**
 * AUTOLOADER GLOBAL - Plateforme Stage
 * Charge automatiquement les classes
 */

spl_autoload_register(function ($class) {

    $basePaths = [
        __DIR__ . '/../classes/',       // dossier classes principales
        __DIR__ . '/../app/helpers/'    // dossier Auth.php
    ];

    foreach ($basePaths as $base) {
        $file = $base . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }

    die("❌ Classe introuvable : <$class>");
});
