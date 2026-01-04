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
    [$isSuccess, $message] = $controller->login([
        'email' => trim($_POST['email'] ?? ''),
        'password' => $_POST['password'] ?? '',
    ]);

    if ($isSuccess) {
        $role = $_SESSION['user_role'] ?? '';
        if ($role === 'admin') {
            header('Location: admin.php');
        } elseif ($role === 'teacher') {
            header('Location: teacher_dashboard.php');
        } elseif ($role === 'student') {
            header('Location: student_dashboard.php');
        } else {
            header('Location: dashboard.php');
        }
        exit;
    }
}

$pageTitle = 'Connexion';
Layout::renderHeader($pageTitle);
?>
<div class="row justify-content-center">
    <div class="col-lg-5">
        <div class="card card-auth p-4">
            <h1 class="h3 mb-2">Connexion</h1>
            <p class="text-secondary mb-4">Accédez à votre espace personnel.</p>
            <?php if ($message !== null): ?>
                <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                    <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
                </div>
            <?php endif; ?>
            <form method="POST" class="row g-3" novalidate>
                <div class="col-12">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="password">Mot de passe</label>
                    <input class="form-control" type="password" id="password" name="password" required>
                </div>
                <div class="col-12 d-grid">
                    <button class="btn btn-primary" type="submit">Se connecter</button>
                </div>
            </form>
            <div class="mt-4 text-center">
                <p class="mb-1">Pas encore de compte ? <a href="register.php">Inscrivez-vous</a></p>
                <p class="mb-0"><a href="forgot_password.php">Mot de passe oublié ?</a></p>
            </div>
        </div>
    </div>
</div>
<?php Layout::renderFooter(); ?>
