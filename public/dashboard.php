<?php
declare(strict_types=1);

session_start();

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Redirect based on user role
if ($_SESSION['user_role'] === 'teacher') {
    header('Location: teacher_dashboard.php');
    exit;
}

if ($_SESSION['user_role'] === 'student') {
    header('Location: student_dashboard.php');
    exit;
}

// Fallback for any other roles (e.g., admin)
$pageTitle = 'Tableau de bord';
require_once __DIR__ . '/../Includes/header.php';
?>
<div class="container">
    <h1>Tableau de bord</h1>
    <p>Rôle non défini, affichage du tableau de bord générique.</p>
</div>
<?php
require_once __DIR__ . '/../Includes/footer.php';

