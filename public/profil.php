<?php
require_once '../config/init.php';
Auth::requireRole(['etudiant']);

$pdo = Database::getInstance();
$id = Auth::id();

// UPDATE
if($_SERVER['REQUEST_METHOD']=='POST') {

    $telephone = $_POST['telephone'];
    $filiere   = $_POST['filiere'];

    // UPLOAD PHOTO
    if(!empty($_FILES['photo']['name'])) {
        $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
        $photo = uniqid().".".$ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], "assets/uploads/".$photo);

        $stmt = $pdo->prepare("UPDATE users SET telephone=?, filiere=?, photo=? WHERE id_user=?");
        $stmt->execute([$telephone, $filiere, $photo, $id]);
    } else {
        $stmt = $pdo->prepare("UPDATE users SET telephone=?, filiere=? WHERE id_user=?");
        $stmt->execute([$telephone, $filiere, $id]);
    }

    set_flash("success","Profil mis à jour.");
    header("Location: profil.php");
}

// FETCH
$stmt = $pdo->prepare("SELECT * FROM users WHERE id_user=?");
$stmt->execute([$id]);
$user = $stmt->fetch();
