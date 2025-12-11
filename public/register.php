<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

$controller = new AuthController();
$message = null;
$isSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    [$isSuccess, $message] = $controller->register([
        'name' => trim($_POST['name'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
        'role' => $_POST['role'] ?? 'student',
        'bio' => $_POST['bio'] ?? '',
    ]);
}

$pageTitle = 'Inscription';
Layout::renderHeader($pageTitle);
?>
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card card-auth p-4">
            <h1 class="h3 mb-2">Créez votre compte</h1>
            <p class="text-secondary mb-4">Rejoignez la plateforme en tant que professeur ou élève.</p>
            <?php if ($message !== null): ?>
                <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                    <?php 
                    // If message contains HTML (like verification links), render it; otherwise escape it
                    if ($isSuccess && (strpos($message, '<a href') !== false || strpos($message, 'Lien de vérification') !== false)) {
                        echo $message;
                    } else {
                        echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
                    }
                    ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="row g-3" novalidate>
                <div class="col-12">
                    <label class="form-label" for="name">Nom complet</label>
                    <input class="form-control" type="text" id="name" name="name" required value="<?php echo htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Mot de passe</label>
                    <input class="form-control" type="password" id="password" name="password" minlength="8" required>
                    <small class="text-muted">Minimum 8 caractères</small>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password_confirm">Confirmation</label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" minlength="8" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Rôle</label>
                    <select class="form-select" id="role" name="role">
                        <option value="student" <?php echo (($_POST['role'] ?? '') === 'student') ? 'selected' : ''; ?>>Élève</option>
                        <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher') ? 'selected' : ''; ?>>Professeur</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="bio">Biographie (optionnel)</label>
                    <textarea class="form-control" id="bio" name="bio" rows="3" placeholder="Expliquez votre parcours musical..."><?php echo htmlspecialchars($_POST['bio'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Créer mon compte</button>
                </div>
            </form>
            <div class="mt-4 text-center">
                <p class="mb-0">Déjà inscrit ? <a href="login.php">Connectez-vous</a></p>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
