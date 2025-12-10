<?php
require_once __DIR__ . '/../../config/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailService {

    public static function send(string $to, string $subject, string $body): bool {

        $mail = new PHPMailer(true);

        try {

            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'tonmail@gmail.com'; 
            $mail->Password = 'motdepasse_app';   // mot de passe application Gmail
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('tonmail@gmail.com', 'Plateforme Stages - Université de Dosso');
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = nl2br($body);

            $mail->send();
            return true;

        } catch (Exception $e) {
            error_log("Erreur Mail : ".$e->getMessage());
            return false;
        }
    }


    // ⚠️ FONCTION MANQUANTE — Ajout obligatoire !
    public static function send_activation_email(string $email, string $token): bool {

        $lien = "http://localhost/plateforme_stage/public/activate.php?token=$token";

        $message = "
            <h2>Activation de votre Compte</h2>
            <p>Merci pour votre inscription.</p>
            <p>Cliquez ici pour activer votre compte :</p>
            <p>
                <a href='$lien' 
                   style='background:#0D6EFD;color:white;padding:10px 20px;border-radius:8px;text-decoration:none;'>
                   Activer mon compte
                </a>
            </p>
        ";

        return self::send($email, "Activation de votre compte", $message);
    }
}
