<?php
// ================================
// CONFIGURATION GÉNÉRALE
// ================================

// Affichage erreurs en développement (désactiver en production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// ================================
// BASE DE DONNÉES
// ================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'plateforme_stage');
define('DB_USER', 'root');   // à adapter
define('DB_PASS', '');       // à adapter
define('DB_CHARSET', 'utf8mb4');

// ================================
// URL DU PROJET
// ================================
define('BASE_URL', 'http://localhost/plateforme_stage/public');

// ================================
// UPLOAD
// ================================
define('UPLOAD_DIR', __DIR__ . '/../public/assets/uploads');
define('UPLOAD_MAX_SIZE', 5 * 1024 * 1024); // 5 Mo

// Types de fichiers autorisés
define('UPLOAD_TYPES', [
    'application/pdf'
]);

// ================================
// SÉCURITÉ
// ================================
define('SESSION_NAME', 'plateforme_stage');

// Nom de session personnalisé
session_name(SESSION_NAME);
