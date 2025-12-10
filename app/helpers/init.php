<?php
// À METTRE DANS init.php OU helpers.php

function send_activation_email(string $email, string $prenom, string $token): void {
    $activationLink = "http://localhost/plateforme_stage/public/activate.php?token=".$token;

    $subject = "Activation de votre compte - Plateforme de stages";
    $message = "Bonjour $prenom,\n\n".
               "Merci de vous être inscrit sur la plateforme de gestion des stages.\n\n".
               "Pour activer votre compte, veuillez cliquer sur le lien suivant :\n$activationLink\n\n".
               "Si vous n'êtes pas à l'origine de cette inscription, ignorez cet email.\n";

    $headers = "From: no-reply@plateforme-stage.com\r\n";

    // Version simple (mail natif PHP) :
    @mail($email, $subject, $message, $headers);
}

function send_sms_otp(string $telephone, string $otp): void {
    // Ici, tu intégreras ton API SMS (Orange/SMS API, Twilio, etc.)
    // Pour le moment, on laisse une fonction "vide" pour ne pas casser le code.
    // Exemple d'appel futur : appel API HTTP avec cURL.
}
