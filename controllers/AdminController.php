<?php
declare(strict_types=1);

namespace App\Controllers;

use PDO;
// Import de la fonction de connexion propre à votre projet
use function App\Config\getDbConnection; 

class AdminController
{
    private PDO $db;

    public function __construct()
    {
        // CORRECTION : On utilise la fonction existante du projet au lieu de la classe introuvable
        $this->db = getDbConnection();
    }

    /**
     * Récupère les avis (avec recherche optionnelle sur le commentaire)
     */
    public function getAllReviews(?string $search = null): array
    {
        $sql = "
            SELECT 
                r.*, 
                student.name as student_name, 
                teacher.name as teacher_name 
            FROM reviews r
            LEFT JOIN users student ON r.student_id = student.id
            LEFT JOIN users teacher ON r.teacher_id = teacher.id
        ";

        $params = [];
        if (!empty($search)) {
            $sql .= " WHERE r.comment LIKE :search";
            $params['search'] = "%$search%";
        }
        
        $sql .= " ORDER BY r.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Récupère les utilisateurs (avec recherche optionnelle sur le nom)
     */
    public function getAllUsers(?string $search = null): array
    {
        $sql = "SELECT id, name, email, role, created_at FROM users";
        
        $params = [];
        if (!empty($search)) {
            $sql .= " WHERE name LIKE :search";
            $params['search'] = "%$search%";
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Envoie un mail puis supprime l'utilisateur
     */
    public function deleteUser(int $userId): array
    {
        try {
            // 1. Récupérer les infos pour l'email
            $stmt = $this->db->prepare("SELECT email, name FROM users WHERE id = :id");
            $stmt->execute(['id' => $userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return [false, "Utilisateur introuvable."];
            }

            // 2. Envoyer l'email
            $to = $user['email'];
            $subject = "Suppression de votre compte";
            $message = "Bonjour " . htmlspecialchars($user['name']) . ",\n\n" .
                       "Nous vous informons que votre compte a été supprimé par l'administration.\n\n" .
                       "Cordialement,\nL'équipe administrative.";
            
            $headers = 'From: no-reply@musicschool.com' . "\r\n" .
                       'Reply-To: contact@musicschool.com';

            // Le @ évite d'afficher une erreur si le serveur mail n'est pas configuré en local
            @mail($to, $subject, $message, $headers);

            // 3. Supprimer l'utilisateur
            $sql = "DELETE FROM users WHERE id = :id";
            $deleteStmt = $this->db->prepare($sql);
            $deleteStmt->execute(['id' => $userId]);
            
            return [true, "L'utilisateur a été notifié et supprimé."];

        } catch (\Exception $e) {
            return [false, "Erreur lors de la suppression : " . $e->getMessage()];
        }
    }

    public function deleteReview(int $reviewId): array
    {
        try {
            $sql = "DELETE FROM reviews WHERE id = :id";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['id' => $reviewId]);
            return [true, "L'avis a été supprimé."];
        } catch (\Exception $e) {
            return [false, "Erreur lors de la suppression : " . $e->getMessage()];
        }
    }
}
