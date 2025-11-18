<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

$controller = new AuthController();
$message = 'Aucun token de vérification fourni.';
$isSuccess = false;

if (!empty($_GET['token'])) {
    [$isSuccess, $message] = $controller->verifyToken($_GET['token']);
}

$pageTitle = 'Vérification du compte';
Layout::renderHeader($pageTitle);
?>
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card card-auth p-4 text-center">
            <h1 class="h3 mb-3">Activation du compte</h1>
            <div class="display-4 mb-3"><?php echo $isSuccess ? '✅' : '⚠️'; ?></div>
            <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-warning'; ?>">
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <a class="btn btn-primary" href="login.php">Aller à la connexion</a>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
