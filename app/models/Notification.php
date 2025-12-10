<?php

class Notification {
    private PDO $pdo;

    public function __construct() {
        $this->pdo = Database::getInstance();
    }

    // Créer une notification
    public function create(int $id_user, string $message): bool {
        // ⚠️ On enlève date_creation car la colonne n'existe pas dans ta BD
        $sql = "INSERT INTO notifications (id_user, message, lu)
                VALUES (?, ?, 0)";
        return $this->pdo->prepare($sql)->execute([$id_user, $message]);
    }

    // Récupérer les notifications non lues
    public function unread(int $id_user): array {
        // ⚠️ On enlève date_creation du SELECT et de ORDER BY
        $sql = "SELECT id_notif, message
                FROM notifications
                WHERE id_user = ? AND lu = 0
                ORDER BY id_notif DESC";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$id_user]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Marquer une notification comme lue
    public function markAsRead(int $id_notif): bool {
        $sql = "UPDATE notifications SET lu = 1 WHERE id_notif = ?";
        return $this->pdo->prepare($sql)->execute([$id_notif]);
    }

    // Compter notifications non lues
    public function countUnread(int $id_user): int {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM notifications WHERE id_user = ? AND lu = 0"
        );
        $stmt->execute([$id_user]);
        return (int) $stmt->fetchColumn();
    }
}
