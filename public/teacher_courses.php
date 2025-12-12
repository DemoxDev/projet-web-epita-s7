<?php
declare(strict_types=1);

use App\Controllers\CourseController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$controller = new CourseController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                [$isSuccess, $message] = $controller->create($_POST, $teacherId);
                break;
            case 'update':
                [$isSuccess, $message] = $controller->update(
                    (int) ($_POST['course_id'] ?? 0),
                    $teacherId,
                    $_POST
                );
                break;
            case 'delete':
                [$isSuccess, $message] = $controller->delete(
                    (int) ($_POST['course_id'] ?? 0),
                    $teacherId
                );
                break;
            case 'duplicate':
                [$isSuccess, $message] = $controller->duplicate(
                    (int) ($_POST['course_id'] ?? 0),
                    $teacherId
                );
                break;
            case 'toggle_publish':
                [$isSuccess, $message] = $controller->update(
                    (int) ($_POST['course_id'] ?? 0),
                    $teacherId,
                    ['is_published' => ($_POST['is_published'] ?? '0') === '1' ? '1' : '0']
                );
                break;
        }
    }
}

$courses = $controller->getTeacherCourses($teacherId);
$editingCourse = null;
if (isset($_GET['edit'])) {
    $courseId = (int) $_GET['edit'];
    foreach ($courses as $course) {
        if ($course['id'] == $courseId) {
            $editingCourse = $course;
            break;
        }
    }
}

$pageTitle = 'Mes Cours';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Mes Cours</h1>
            <a href="teacher_dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour au tableau de bord
            </a>
        </div>
    </div>

    <?php if ($message !== null): ?>
        <div class="col-12">
            <div class="alert <?php echo $isSuccess ? 'alert-success' : 'alert-danger'; ?>" data-flash>
                <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Create/Edit Form -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">
                    <?php echo $editingCourse ? 'Modifier le cours' : 'Créer un nouveau cours'; ?>
                </h2>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="action" value="<?php echo $editingCourse ? 'update' : 'create'; ?>">
                    <?php if ($editingCourse): ?>
                        <input type="hidden" name="course_id" value="<?php echo $editingCourse['id']; ?>">
                    <?php endif; ?>

                    <div class="col-12">
                        <label class="form-label">Titre du cours *</label>
                        <input class="form-control" type="text" name="title" required
                               value="<?php echo htmlspecialchars($editingCourse['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="3"><?php echo htmlspecialchars($editingCourse['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Niveau *</label>
                        <select class="form-select" name="level" required>
                            <option value="beginner" <?php echo ($editingCourse['level'] ?? '') === 'beginner' ? 'selected' : ''; ?>>Débutant</option>
                            <option value="intermediate" <?php echo ($editingCourse['level'] ?? '') === 'intermediate' ? 'selected' : ''; ?>>Intermédiaire</option>
                            <option value="advanced" <?php echo ($editingCourse['level'] ?? '') === 'advanced' ? 'selected' : ''; ?>>Avancé</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Durée (minutes) *</label>
                        <input class="form-control" type="number" name="duration" min="15" step="15" required
                               value="<?php echo $editingCourse['duration'] ?? '60'; ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Prix (€) *</label>
                        <input class="form-control" type="number" name="price" min="0" step="0.01" required
                               value="<?php echo $editingCourse['price'] ?? ''; ?>">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Type de cours *</label>
                        <select class="form-select" name="lesson_type" id="lesson_type" required>
                            <option value="individual" <?php echo ($editingCourse['lesson_type'] ?? '') === 'individual' ? 'selected' : ''; ?>>Individuel</option>
                            <option value="group" <?php echo ($editingCourse['lesson_type'] ?? '') === 'group' ? 'selected' : ''; ?>>Groupe</option>
                        </select>
                    </div>

                    <div class="col-12" id="max_students_group" style="display: <?php echo ($editingCourse['lesson_type'] ?? '') === 'group' ? 'block' : 'none'; ?>;">
                        <label class="form-label">Nombre max d'étudiants (groupe)</label>
                        <input class="form-control" type="number" name="max_students" min="2"
                               value="<?php echo $editingCourse['max_students'] ?? ''; ?>">
                    </div>

                    <div class="col-12">
                        <label class="form-label">Matériel requis</label>
                        <input class="form-control" type="text" name="required_material"
                               value="<?php echo htmlspecialchars($editingCourse['required_material'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                               placeholder="Ex: Piano, Guitare, etc.">
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_published" value="1" id="is_published"
                                   <?php echo ($editingCourse['is_published'] ?? true) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="is_published">
                                Publier le cours (visible pour les élèves)
                            </label>
                        </div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">
                            <?php echo $editingCourse ? 'Mettre à jour' : 'Créer le cours'; ?>
                        </button>
                        <?php if ($editingCourse): ?>
                            <a href="teacher_courses.php" class="btn btn-outline-secondary w-100 mt-2">Annuler</a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Courses List -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Mes cours (<?php echo count($courses); ?>)</h2>
                
                <?php if (empty($courses)): ?>
                    <p class="text-muted">Aucun cours créé pour le moment.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Niveau</th>
                                    <th>Durée</th>
                                    <th>Prix</th>
                                    <th>Type</th>
                                    <th>Statut</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($courses as $course): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <?php if ($course['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars(substr($course['description'], 0, 50), ENT_QUOTES, 'UTF-8'); ?>...</small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo ucfirst($course['level']); ?></td>
                                        <td><?php echo $course['duration']; ?>min</td>
                                        <td><?php echo number_format((float) $course['price'], 2); ?>€</td>
                                        <td>
                                            <?php echo $course['lesson_type'] === 'group' ? 'Groupe' : 'Individuel'; ?>
                                            <?php if ($course['lesson_type'] === 'group' && $course['max_students']): ?>
                                                <br><small>(max <?php echo $course['max_students']; ?>)</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $course['is_published'] ? 'success' : 'secondary'; ?>">
                                                <?php echo $course['is_published'] ? 'Publié' : 'Brouillon'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="?edit=<?php echo $course['id']; ?>" class="btn btn-outline-primary" title="Modifier">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Dupliquer ce cours ?');">
                                                    <input type="hidden" name="action" value="duplicate">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <button class="btn btn-outline-info" type="submit" title="Dupliquer">
                                                        <i class="fas fa-copy"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('<?php echo $course['is_published'] ? 'Dépublier' : 'Publier'; ?> ce cours ?');">
                                                    <input type="hidden" name="action" value="toggle_publish">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <input type="hidden" name="is_published" value="<?php echo $course['is_published'] ? '0' : '1'; ?>">
                                                    <button class="btn btn-outline-<?php echo $course['is_published'] ? 'warning' : 'success'; ?>" type="submit" title="<?php echo $course['is_published'] ? 'Dépublier' : 'Publier'; ?>">
                                                        <i class="fas fa-<?php echo $course['is_published'] ? 'eye-slash' : 'eye'; ?>"></i>
                                                    </button>
                                                </form>
                                                <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce cours ? Cette action est irréversible.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                    <button class="btn btn-outline-danger" type="submit" title="Supprimer">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('lesson_type').addEventListener('change', function() {
    const maxStudentsGroup = document.getElementById('max_students_group');
    if (this.value === 'group') {
        maxStudentsGroup.style.display = 'block';
    } else {
        maxStudentsGroup.style.display = 'none';
    }
});
</script>

<?php Layout::renderFooter(); ?>

