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
    [$isSuccess, $message] = $controller->requestPasswordReset([
        'email' => trim($_POST['email'] ?? ''),
    ]);
}

$pageTitle = 'Mot de passe oublié';
Layout::renderHeader($pageTitle);
?>
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card card-auth p-4">
            <h1 class="h3 mb-2">Réinitialiser le mot de passe</h1>
            <p class="text-secondary mb-4">Saisissez votre email, nous vous enverrons un lien.</p>
            <?php if ($message !== null): ?>
                <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                    <?php echo $message; // message already escaped in controller for fallback link ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="row g-3" novalidate>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Envoyer le lien</button>
                </div>
            </form>
            <div class="mt-4 text-center">
                <p class="mb-0"><a href="login.php">Retour à la connexion</a></p>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
