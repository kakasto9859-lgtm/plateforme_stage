<?php
require_once '../config/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ======================
    // CSRF
    // ======================
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('danger', "Erreur de sécurité CSRF.");
        header("Location: register.php"); exit;
    }

    // ======================
    // DONNÉES COMMUNES
    // ======================
    $role = $_POST['role'] ?? '';
    $email = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
    $password = $_POST['password'] ?? '';
    $telephone = preg_replace('/[^0-9]/','',$_POST['telephone'] ?? '');

    // ======================
    // DONNÉES PAR RÔLE
    // ======================
    $nom = $prenom = $filiere = $ville = null;

    if (in_array($role, ['etudiant','enseignant'])) {
        $nom = trim($_POST['nom'] ?? '');
        $prenom = trim($_POST['prenom'] ?? '');
        $filiere = trim($_POST['filiere'] ?? '');
        if ($role === 'enseignant') $filiere = null;
    }

    if ($role === 'entreprise') {
        $nom = trim($_POST['nom_entreprise'] ?? '');
        $ville = trim($_POST['ville'] ?? '');
        $prenom = null;
        $filiere = null;
    }

    // ======================
    // VALIDATION
    // ======================
    $errors = [];

    if (!$role) $errors[] = "Rôle obligatoire.";
    if (!$email) $errors[] = "Email invalide.";
    if (strlen($password) < 6) $errors[] = "Mot de passe trop court (min 6 caractères).";
    if (strlen($telephone) != 8) $errors[] = "Téléphone invalide (8 chiffres requis).";

    if (in_array($role,['etudiant','enseignant']) && (!$nom || !$prenom))
        $errors[] = "Nom & prénom obligatoires.";

    if ($role === 'etudiant' && !$filiere)
        $errors[] = "Filière obligatoire.";

    if ($role === 'entreprise' && !$ville)
        $errors[] = "Ville obligatoire.";

    if ($errors) {
        set_flash('danger', $errors);
        header("Location: register.php"); exit;
    }

    // ======================
    // PHOTO
    // ======================
    $photo = null;

    if (!empty($_FILES['photo']['name'])) {

        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg','jpeg','png','webp'];

        if (!in_array($ext, $allowed)) {
            set_flash('danger',"Format photo invalide."); 
            header("Location: register.php"); exit;
        }

        $photo = uniqid('p_') . '.' . $ext;
        move_uploaded_file($_FILES['photo']['tmp_name'], 'assets/uploads/' . $photo);
    }

    // ======================
    // EMAIL / TEL UNIQUE
    // ======================
    $pdo = Database::getInstance();
    $check = $pdo->prepare("SELECT id_user FROM users WHERE email = ? OR telephone = ?");
    $check->execute([$email, $telephone]);

    if ($check->fetch()) {
        set_flash('danger','Email ou téléphone déjà utilisé.');
        header("Location: register.php"); exit;
    }

    // ======================
    // SÉCURITÉ
    // ======================
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $activationToken = bin2hex(random_bytes(32));
    $otp = random_int(100000,999999);
    $otpExpire = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // ======================
    // INSERTION
    // ======================
    $stmt = $pdo->prepare("
        INSERT INTO users (
            nom, prenom, telephone, filiere, ville,
            email, photo, mot_de_passe, role,
            activation_token, is_active,
            phone_otp, phone_otp_expires, phone_verified,
            created_at
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())
    ");

    $stmt->execute([
        $nom,
        $prenom,
        $telephone,
        $filiere,
        $ville,
        $email,
        $photo,
        $hash,
        $role,
        $activationToken,
        0,
        $otp,
        $otpExpire,
        0
    ]);

    // ======================
    // EMAIL / SMS
    // ======================
    send_activation_email($email, $prenom ?? $nom, $activationToken);
    send_sms_otp($telephone, $otp);

    // ======================
    // FIN
    // ======================
    set_flash('success', [
        "✅ Compte créé avec succès.",
        "📩 Vérifie ton email pour l’activation.",
        "📲 Entre le code reçu par SMS."
    ]);

    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<title>Inscription | Université de Dosso</title>
<link rel="stylesheet" href="assets/css/bootstrap.min.css">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="container page-animate">
<div class="box col-md-7 mx-auto mt-5">

<h3 class="text-center">Inscription</h3>
<?php display_flash(); ?>

<form method="POST" enctype="multipart/form-data">

<input type="hidden" name="csrf_token" value="<?= csrf_token() ?>">

<select name="role" id="role" class="form-control mb-3" onchange="toggleFields()" required>
  <option value="">-- Choisir rôle --</option>
  <option value="etudiant">Étudiant</option>
  <option value="enseignant">Enseignant</option>
  <option value="entreprise">Entreprise</option>
</select>

<div id="bloc_personne" style="display:none">
  <input name="nom" class="form-control mb-2" placeholder="Nom">
  <input name="prenom" class="form-control mb-2" placeholder="Prénom">
  <input name="filiere" id="filiere" class="form-control mb-2" placeholder="Filière">
</div>

<div id="bloc_entreprise" style="display:none">
  <input name="nom_entreprise" class="form-control mb-2" placeholder="Nom entreprise">
  <input name="ville" class="form-control mb-2" placeholder="Ville">
</div>

<input name="telephone" class="form-control mb-2" placeholder="Téléphone">
<input type="email" name="email" class="form-control mb-2" placeholder="Email">
<input type="password" name="password" class="form-control mb-2" placeholder="Mot de passe">
<input type="file" name="photo" class="form-control mb-3">

<button class="btn btn-custom w-100">Créer compte</button>
</form>
</div>
</div>

<script>
function toggleFields(){
  let role = document.getElementById("role").value;
  bloc_personne.style.display = "none";
  bloc_entreprise.style.display = "none";
  filiere.style.display = "none";

  if(role === "etudiant"){
    bloc_personne.style.display = "block";
    filiere.style.display = "block";
  }

  if(role === "enseignant"){
    bloc_personne.style.display = "block";
  }

  if(role === "entreprise"){
    bloc_entreprise.style.display = "block";
  }
}
</script>

</body>
</html>
