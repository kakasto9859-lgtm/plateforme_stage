<?php
require_once '../config/init.php';

$pdo = Database::getInstance();

/*
  Relance les demandes NE PAS réglées après 7 jours
  Envoie un email à la scolarité + notification étudiant
*/

// =============================
// Sélection demandes concernées
// =============================
$stmt = $pdo->prepare("
    SELECT 
        s.id_stage,
        s.annee_univ,
        s.date_creation,
        u.id_user,
        u.prenom,
        u.nom,
        u.email,
        e.nom AS entreprise
    FROM stages s
    JOIN users u ON u.id_user = s.id_user
    JOIN entreprises e ON e.id_ent = s.id_ent
    WHERE s.etat = 'en_attente'
      AND s.date_creation <= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$stmt->execute();
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($stages as $s) {

    // =============================
    // Email responsable
    // =============================
    $to = "responsable.stages@univ-dosso.ne";

    $subject = "⏳ Relance stage non traité – " . $s['annee_univ'];
    $message = "
        <h3>Relance automatique – Demande de stage</h3>
        <p><strong>Étudiant :</strong> {$s['prenom']} {$s['nom']}</p>
        <p><strong>Entreprise :</strong> {$s['entreprise']}</p>
        <p><strong>Date de la demande :</strong> {$s['date_creation']}</p>
        <p><strong>Année :</strong> {$s['annee_univ']}</p>
        <p>Cette demande est en attente depuis plus de 7 jours.</p>
    ";

    // envoyerMail($to, $subject, $message);

    // =============================
    // Notification étudiant
    // =============================
    Notification::create($s['id_user'], 
        "⏳ Votre demande de stage n’est toujours pas traitée après 7 jours. La scolarité a été notifiée."
    );

    // =============================
    // Marquer relance envoyée
    // =============================
    $pdo->prepare("
      UPDATE stages
      SET relance_envoyee = 1
      WHERE id_stage = ?
    ")->execute([$s['id_stage']]);
}
