<?php

namespace App\Controllers;

use App\Models\MessageModel;
use InvalidArgumentException;
use Throwable;

class MessageController
{
    public function __construct(private readonly MessageModel $messages = new MessageModel()) {}

    public function getUserMessages(int $userId, bool $unreadOnly = false): array
    {
        try {
            return $this->messages->findByUser($userId, $unreadOnly);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function getConversation(int $userId1, int $userId2): array
    {
        try {
            return $this->messages->getConversation($userId1, $userId2);
        } catch (Throwable $e) {
            return [];
        }
    }

    public function send(array $payload, int $senderId): array
    {
        try {
            $this->assertSendPayload($payload);

            $messageId = $this->messages->create([
                'sender_id' => $senderId,
                'receiver_id' => (int) $payload['receiver_id'],
                'subject' => trim($payload['subject'] ?? ''),
                'content' => trim($payload['content']),
                'is_announcement' => isset($payload['is_announcement']) && $payload['is_announcement'] === '1',
                'appointment_id' => !empty($payload['appointment_id']) ? (int) $payload['appointment_id'] : null,
            ]);

            return $this->success('Message envoyé.', ['message_id' => $messageId]);
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function sendBulkAnnouncement(int $teacherId, array $studentIds, string $subject, string $content, ?int $appointmentId = null): array
    {
        try {
            if (empty($studentIds)) {
                throw new InvalidArgumentException('Aucun étudiant sélectionné.');
            }

            $count = $this->messages->sendBulkAnnouncement($teacherId, $studentIds, $subject, $content, $appointmentId);
            return $this->success("Annonce envoyée à $count étudiant(s).");
        } catch (InvalidArgumentException $e) {
            return $this->error($e->getMessage());
        } catch (Throwable $e) {
            return $this->error('Une erreur est survenue: ' . $e->getMessage());
        }
    }

    public function markAsRead(int $messageId, int $userId): void
    {
        try {
            $this->messages->markAsRead($messageId, $userId);
        } catch (Throwable $e) {
            // Silent fail
        }
    }

    public function getUnreadCount(int $userId): int
    {
        try {
            return $this->messages->getUnreadCount($userId);
        } catch (Throwable $e) {
            return 0;
        }
    }

    private function assertSendPayload(array $payload): void
    {
        if (empty($payload['receiver_id'])) {
            throw new InvalidArgumentException('Destinataire requis.');
        }
        if (empty(trim($payload['content'] ?? ''))) {
            throw new InvalidArgumentException('Le contenu du message est requis.');
        }
    }

    private function success(string $message, array $data = []): array
    {
        return [true, $message, $data];
    }

    private function error(string $message): array
    {
        return [false, $message];
    }
}

