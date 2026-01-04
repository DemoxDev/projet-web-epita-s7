<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

$controller = new AuthController();
$message = null;
$isSuccess = false;
$token = $_GET['token'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['token'] ?? $token;
    [$isSuccess, $message] = $controller->resetPassword($token, [
        'password' => $_POST['password'] ?? '',
        'password_confirm' => $_POST['password_confirm'] ?? '',
    ]);
}

$pageTitle = 'Nouveau mot de passe';
Layout::renderHeader($pageTitle);
?>
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card card-auth p-4">
            <h1 class="h3 mb-2">Définir un nouveau mot de passe</h1>
            <p class="text-secondary mb-4">Le lien est valable 1 heure.</p>
            <?php if ($message !== null): ?>
                <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="row g-3" novalidate>
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <div class="col-12">
                    <label class="form-label" for="password">Nouveau mot de passe</label>
                    <input class="form-control" type="password" id="password" name="password" required minlength="8">
                </div>
                <div class="col-12">
                    <label class="form-label" for="password_confirm">Confirmer le mot de passe</label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" required minlength="8">
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Mettre à jour</button>
                </div>
            </form>
            <div class="mt-4 text-center">
                <p class="mb-0"><a href="login.php">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
