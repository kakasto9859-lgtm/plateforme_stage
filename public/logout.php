<?php
require_once '../config/init.php';   // ✅ charge config, session, auth, csrf, database

Auth::logout();
set_flash('success', 'Déconnexion réussie.');
header('Location: index.php');
exit;
