<?php

namespace App\Models;

use function App\Config\getDbConnection;

class MessageModel
{
    public function findByUser(int $userId, bool $unreadOnly = false): array
    {
        $sql = '
            SELECT m.*, 
                   sender.name as sender_name,
                   receiver.name as receiver_name
            FROM messages m
            INNER JOIN users sender ON m.sender_id = sender.id
            INNER JOIN users receiver ON m.receiver_id = receiver.id
            WHERE m.receiver_id = :user_id OR m.sender_id = :user_id
        ';

        if ($unreadOnly) {
            $sql .= ' AND m.is_read = FALSE AND m.receiver_id = :user_id';
        }

        $sql .= ' ORDER BY m.created_at DESC';

        $stmt = getDbConnection()->prepare($sql);
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    public function getConversation(int $userId1, int $userId2): array
    {
        $stmt = getDbConnection()->prepare('
            SELECT m.*, 
                   sender.name as sender_name
            FROM messages m
            INNER JOIN users sender ON m.sender_id = sender.id
            WHERE (m.sender_id = :user1 AND m.receiver_id = :user2)
               OR (m.sender_id = :user2 AND m.receiver_id = :user1)
            ORDER BY m.created_at ASC
        ');
        $stmt->execute([
            'user1' => $userId1,
            'user2' => $userId2,
        ]);
        return $stmt->fetchAll() ?: [];
    }

    public function create(array $data): int
    {
        $stmt = getDbConnection()->prepare('
            INSERT INTO messages (sender_id, receiver_id, subject, content, is_announcement, appointment_id)
            VALUES (:sender_id, :receiver_id, :subject, :content, :is_announcement, :appointment_id)
        ');
        $stmt->execute([
            'sender_id' => $data['sender_id'],
            'receiver_id' => $data['receiver_id'],
            'subject' => $data['subject'] ?? null,
            'content' => $data['content'],
            'is_announcement' => $data['is_announcement'] ?? false,
            'appointment_id' => $data['appointment_id'] ?? null,
        ]);

        return (int) getDbConnection()->lastInsertId();
    }

    public function markAsRead(int $messageId, int $userId): void
    {
        $stmt = getDbConnection()->prepare('
            UPDATE messages 
            SET is_read = TRUE 
            WHERE id = :id AND receiver_id = :user_id
        ');
        $stmt->execute([
            'id' => $messageId,
            'user_id' => $userId,
        ]);
    }

    public function getUnreadCount(int $userId): int
    {
        $stmt = getDbConnection()->prepare('
            SELECT COUNT(*) as count
            FROM messages
            WHERE receiver_id = :user_id AND is_read = FALSE
        ');
        $stmt->execute(['user_id' => $userId]);
        $result = $stmt->fetch();
        return (int) ($result['count'] ?? 0);
    }

    public function sendBulkAnnouncement(int $teacherId, array $studentIds, string $subject, string $content, ?int $appointmentId = null): int
    {
        $count = 0;
        foreach ($studentIds as $studentId) {
            $this->create([
                'sender_id' => $teacherId,
                'receiver_id' => $studentId,
                'subject' => $subject,
                'content' => $content,
                'is_announcement' => true,
                'appointment_id' => $appointmentId,
            ]);
            $count++;
        }
        return $count;
    }
}

