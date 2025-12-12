<?php

namespace App\Controllers;

use App\Models\UserModel;
use InvalidArgumentException;
use Throwable;
use function App\Config\getDbConnection;
use const App\Config\MAIL_FROM;
use const App\Config\MAIL_FROM_NAME;

class AuthController
{
    public function __construct(private readonly UserModel $users = new UserModel()) {}

    public function register(array $payload): array
    {
        try {
            $this->assertRegistrationPayload($payload);
            $name = trim($payload['name']);
            $email = trim($payload['email']);
            $role = $payload['role'] ?? 'student';
            $bio = trim($payload['bio'] ?? '');
            $existing = $this->users->findByEmail($email);
            $token = bin2hex(random_bytes(16));
            $passwordHash = password_hash($payload['password'], PASSWORD_DEFAULT);

            if ($existing) {
                if ($existing['verification_token'] === null) {
                    throw new InvalidArgumentException('Un compte vérifié existe déjà avec cet email.');
                }

                $this->users->updateToken((int) $existing['id'], $token);
                $this->updateExistingUser((int) $existing['id'], $name, $passwordHash, $role, $bio);
            } else {
                $this->users->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $passwordHash,
                    'role' => $role,
                    'bio' => $bio,
                    'verification_token' => $token,
                ]);
            }

            $link = $this->generateVerificationLink($token);
            $emailSent = $this->sendVerificationEmail($email, $name, $link);
            if ($emailSent) {
                $response = $this->success('Inscription réussie. Vérifiez vos emails pour activer votre compte.');
            } else {
                // On Windows/development, email might fail - show link directly
                $response = $this->success('Inscription réussie. Lien de vérification: <a href="' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . '</a>');
            }
        } catch (InvalidArgumentException $exception) {
            $response = $this->error($exception->getMessage());
        } catch (Throwable $exception) {
            $response = $this->error('Une erreur est survenue: ' . $exception->getMessage());
        }

        return $response;
    }

    public function login(array $payload): array
    {
        try {
            $this->assertLoginPayload($payload);
            $email = trim($payload['email']);
            $password = $payload['password'];
            $user = $this->users->findByEmail($email);

            if (!$user || !password_verify($password, $user['password'])) {
                throw new InvalidArgumentException('Identifiants incorrects.');
            }

            if ($user['verification_token'] !== null) {
                throw new InvalidArgumentException('Veuillez vérifier votre compte avant de vous connecter.');
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['user_name'] = $user['name'];
            $response = $this->success('Connexion réussie.');
        } catch (InvalidArgumentException $exception) {
            $response = $this->error($exception->getMessage());
        } catch (Throwable $exception) {
            $response = $this->error('Une erreur est survenue: ' . $exception->getMessage());
        }

        return $response;
    }

    public function verifyToken(string $token): array
    {
        $stmt = getDbConnection()->prepare('SELECT id, verification_token FROM users WHERE verification_token = :token');
        $stmt->execute(['token' => $token]);
        $user = $stmt->fetch();

        if (!$user) {
            return [false, 'Token invalide ou expiré.'];
        }

        if ($user['verification_token'] === null) {
            return [true, 'Compte déjà vérifié.'];
        }

        $this->users->updateToken((int) $user['id'], null);
        return [true, 'Votre compte est maintenant vérifié.'];
    }

    private function sendVerificationEmail(string $email, string $name, string $link): bool
    {
        $subject = 'Vérifiez votre compte';
        $htmlBody = sprintf('<p>Bonjour %s,</p><p>Merci pour votre inscription. Cliquez sur ce lien pour activer votre compte :</p><p><a href="%s">%s</a></p>', htmlspecialchars($name, ENT_QUOTES, 'UTF-8'), $link, $link);
        $textBody = "Bonjour $name,\nMerci pour votre inscription. Copiez ce lien dans votre navigateur : $link";

        $mailerClass = '\\PHPMailer\\PHPMailer\\PHPMailer';
        if (class_exists($mailerClass)) {
            try {
                $mailer = new $mailerClass(true);
                // On Windows, sendmail doesn't exist, so use mail() function instead
                if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                    // Skip PHPMailer on Windows, use mail() function directly
                } else {
                    $mailer->isSendmail();
                    $mailer->CharSet = 'UTF-8';
                    $mailer->Encoding = 'base64';
                    $mailer->setFrom(MAIL_FROM, MAIL_FROM_NAME);
                    $mailer->addAddress($email, $name);
                    $mailer->isHTML(true);
                    $mailer->Subject = $subject;
                    $mailer->Body = $htmlBody;
                    $mailer->AltBody = $textBody;
                    $mailer->send();
                    return true;
                }
            } catch (Throwable $e) {
                // If PHPMailer fails, fall back to mail() function
            }
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            'From: ' . MAIL_FROM_NAME . ' <' . MAIL_FROM . '>',
        ];

        $result = @mail($email, $subject, $htmlBody, implode("\r\n", $headers));
        return $result !== false;
    }

    private function assertRegistrationPayload(array $payload): void
    {
        $required = ['name', 'email', 'password', 'password_confirm'];
        foreach ($required as $field) {
            if (empty($payload[$field])) {
                throw new InvalidArgumentException('Tous les champs obligatoires doivent être remplis.');
            }
        }

        if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Adresse email invalide.');
        }

        if (strlen($payload['password']) < 8) {
            throw new InvalidArgumentException('Le mot de passe doit contenir au moins 8 caractères.');
        }

        if ($payload['password'] !== $payload['password_confirm']) {
            throw new InvalidArgumentException('Les mots de passe doivent correspondre.');
        }
    }

    private function assertLoginPayload(array $payload): void
    {
        if (empty($payload['email']) || empty($payload['password'])) {
            throw new InvalidArgumentException('Email et mot de passe sont requis.');
        }

        if (!filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Adresse email invalide.');
        }
    }

    private function success(string $message): array
    {
        return [true, $message];
    }

    private function error(string $message): array
    {
        return [false, $message];
    }

    private function generateVerificationLink(string $token): string
    {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/public/index.php'), '/');
        return sprintf('%s://%s%s/verify.php?token=%s', $protocol, $host, $base, $token);
    }

    private function updateExistingUser(int $userId, string $name, string $passwordHash, string $role, string $bio): void
    {
        $stmt = getDbConnection()->prepare('UPDATE users SET name = :name, password = :password, role = :role, bio = :bio WHERE id = :id');
        $stmt->execute([
            'name' => $name,
            'password' => $passwordHash,
            'role' => $role,
            'bio' => $bio,
            'id' => $userId,
        ]);
    }
}
