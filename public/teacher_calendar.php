<?php
declare(strict_types=1);

use App\Controllers\AppointmentController;
use App\Controllers\CourseController;
use App\Includes\Layout;

session_start();

require_once dirname(__DIR__) . '/vendor/autoload.php';

if (empty($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header('Location: login.php');
    exit;
}

$teacherId = (int) $_SESSION['user_id'];
$appointmentController = new AppointmentController();
$courseController = new CourseController();
$message = null;
$isSuccess = false;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'create':
                [$isSuccess, $message] = $appointmentController->create($_POST, $teacherId);
                break;
            case 'cancel':
                [$isSuccess, $message] = $appointmentController->cancel(
                    (int) ($_POST['appointment_id'] ?? 0),
                    $teacherId
                );
                break;
            case 'delete':
                [$isSuccess, $message] = $appointmentController->delete(
                    (int) ($_POST['appointment_id'] ?? 0),
                    $teacherId
                );
                break;
            case 'delete_recurrence_group':
                [$isSuccess, $message] = $appointmentController->deleteRecurrenceGroup(
                    $_POST['recurrence_group_id'] ?? '',
                    $teacherId
                );
                break;
        }
    }
}

$appointments = $appointmentController->getTeacherAppointments($teacherId);
$courses = $courseController->getTeacherCourses($teacherId, true);
$filterStatus = $_GET['status'] ?? null;
$filterCourse = isset($_GET['course_id']) ? (int) $_GET['course_id'] : null;

if ($filterStatus) {
    $appointments = array_filter($appointments, fn($a) => $a['status'] === $filterStatus);
}
if ($filterCourse) {
    $appointments = array_filter($appointments, fn($a) => $a['course_id'] == $filterCourse);
}

$pageTitle = 'Calendrier - Créneaux';
Layout::renderHeader($pageTitle);
?>

<div class="row g-4">
    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="h3 mb-0">Calendrier - Créneaux</h1>
            <a href="teacher_dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-2"></i>Retour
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

    <!-- Create Appointment Form -->
    <div class="col-lg-4">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <h2 class="h5 mb-3">Créer un créneau</h2>
                <form method="POST" class="row g-3">
                    <input type="hidden" name="action" value="create">

                    <div class="col-12">
                        <label class="form-label">Cours (optionnel)</label>
                        <select class="form-select" name="course_id" id="courseSelect">
                            <option value="">Aucun cours spécifique</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" 
                                        data-duration="<?php echo (int) $course['duration']; ?>"
                                        data-lesson-type="<?php echo htmlspecialchars($course['lesson_type'], ENT_QUOTES, 'UTF-8'); ?>"
                                        data-max-students="<?php echo $course['max_students'] ? (int) $course['max_students'] : ''; ?>">
                                    <?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Date et heure de début *</label>
                        <input class="form-control" type="datetime-local" name="start_time" step="300" required>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Date et heure de fin *</label>
                        <input class="form-control" type="datetime-local" name="end_time" step="300" required>
                    </div>

                    <div class="col-12" id="courseInfoDisplay" style="display: none;">
                        <div class="alert alert-info mb-0">
                            <small>
                                <i class="fas fa-info-circle me-1"></i>
                                <span id="courseTypeText"></span>
                                <span id="courseMaxStudentsText"></span>
                            </small>
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="repeats" id="repeatsCheck" value="1">
                            <label class="form-check-label" for="repeatsCheck">
                                Répéter
                            </label>
                        </div>
                    </div>

                    <!-- Recurrence Dialog -->
                    <div class="col-12" id="recurrenceOptions" style="display: none;">
                        <div class="card bg-light border">
                            <div class="card-body">
                                <h6 class="card-title mb-3">Récurrence personnalisée</h6>
                                
                                <div class="row g-3 mb-3">
                                    <div class="col-auto">
                                        <label class="form-label">Répéter tous les</label>
                                    </div>
                                    <div class="col-auto">
                                        <input class="form-control" type="number" name="repeat_interval" id="repeatInterval" value="1" min="1" style="width: 70px;">
                                    </div>
                                    <div class="col-auto">
                                        <select class="form-select" name="repeat_frequency" id="repeatFrequency" style="width: auto;">
                                            <option value="day">jour(s)</option>
                                            <option value="week" selected>semaine(s)</option>
                                            <option value="month">mois</option>
                                            <option value="year">année(s)</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3" id="repeatOnWeekDays" style="display: none;">
                                    <label class="form-label">Répéter le</label>
                                    <div class="btn-group d-flex" role="group">
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="dayMon" value="1">
                                        <label class="btn btn-outline-primary" for="dayMon">L</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="dayTue" value="2">
                                        <label class="btn btn-outline-primary" for="dayTue">M</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="dayWed" value="3">
                                        <label class="btn btn-outline-primary" for="dayWed">M</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="dayThu" value="4">
                                        <label class="btn btn-outline-primary" for="dayThu">J</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="dayFri" value="5">
                                        <label class="btn btn-outline-primary" for="dayFri">V</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="daySat" value="6">
                                        <label class="btn btn-outline-primary" for="daySat">S</label>
                                        
                                        <input type="checkbox" class="btn-check" name="repeat_days[]" id="daySun" value="0">
                                        <label class="btn btn-outline-primary" for="daySun">D</label>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Se termine</label>
                                    <div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="repeat_end_type" id="endNever" value="never" checked>
                                            <label class="form-check-label" for="endNever">
                                                Jamais
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="repeat_end_type" id="endOn" value="on">
                                            <label class="form-check-label" for="endOn">
                                                Le <input class="form-control form-control-sm d-inline-block" type="date" name="repeat_end_date" id="repeatEndDate" style="width: auto;" disabled>
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="repeat_end_type" id="endAfter" value="after">
                                            <label class="form-check-label" for="endAfter">
                                                Après <input class="form-control form-control-sm d-inline-block" type="number" name="repeat_end_count" id="repeatEndCount" value="10" min="1" style="width: 80px;" disabled> occurrences
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-12">
                        <button class="btn btn-primary w-100" type="submit">Créer le créneau</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Filters -->
        <div class="card shadow-sm border-0 mt-3">
            <div class="card-body">
                <h2 class="h5 mb-3">Filtres</h2>
                <form method="GET" class="row g-2">
                    <div class="col-12">
                        <label class="form-label">Statut</label>
                        <select class="form-select" name="status" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            <option value="open" <?php echo $filterStatus === 'open' ? 'selected' : ''; ?>>Libre</option>
                            <option value="booked" <?php echo $filterStatus === 'booked' ? 'selected' : ''; ?>>Réservé</option>
                            <option value="cancelled" <?php echo $filterStatus === 'cancelled' ? 'selected' : ''; ?>>Annulé</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Cours</label>
                        <select class="form-select" name="course_id" onchange="this.form.submit()">
                            <option value="">Tous</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['id']; ?>" <?php echo $filterCourse == $course['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($course['title'], ENT_QUOTES, 'UTF-8'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php if ($filterStatus || $filterCourse): ?>
                        <div class="col-12">
                            <a href="teacher_calendar.php" class="btn btn-outline-secondary w-100">Réinitialiser</a>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </div>
    </div>

    <!-- Appointments List/Calendar -->
    <div class="col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body">
                <!-- Tabs -->
                <ul class="nav nav-tabs mb-3" id="viewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="list-tab" data-bs-toggle="tab" data-bs-target="#list-view" type="button" role="tab">
                            Liste (<?php echo count($appointments); ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="calendar-tab" data-bs-toggle="tab" data-bs-target="#calendar-view" type="button" role="tab">
                            Calendrier
                        </button>
                    </li>
                </ul>

                <!-- Tab Content -->
                <div class="tab-content" id="viewTabsContent">
                    <!-- List View -->
                    <div class="tab-pane fade show active" id="list-view" role="tabpanel">
                        <?php if (empty($appointments)): ?>
                            <p class="text-muted">Aucun créneau trouvé.</p>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Date/Heure</th>
                                    <th>Cours</th>
                                    <th>Statut</th>
                                    <th>Inscrits</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointments as $apt): ?>
                                    <?php
                                    $start = new DateTime($apt['start_time']);
                                    $end = new DateTime($apt['end_time']);
                                    $statusLabels = [
                                        'open' => ['Libre', 'success'],
                                        'booked' => ['Réservé', 'info'],
                                        'cancelled' => ['Annulé', 'secondary'],
                                        'absent' => ['Absent', 'warning'],
                                    ];
                                    $statusInfo = $statusLabels[$apt['status']] ?? ['Inconnu', 'secondary'];
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo $start->format('d/m/Y'); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo $start->format('H:i'); ?> - <?php echo $end->format('H:i'); ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?php if ($apt['course_title']): ?>
                                                <?php echo htmlspecialchars($apt['course_title'], ENT_QUOTES, 'UTF-8'); ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo $statusInfo[1]; ?>">
                                                <?php echo $statusInfo[0]; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $apt['enrolled_count'] ?? 0; ?>
                                            <?php if ($apt['max_students']): ?>
                                                / <?php echo $apt['max_students']; ?>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <a href="teacher_enrollments.php?appointment_id=<?php echo $apt['id']; ?>" 
                                                   class="btn btn-outline-info" title="Voir les inscriptions">
                                                    <i class="fas fa-users"></i>
                                                </a>
                                                <?php if ($apt['status'] === 'open' || $apt['status'] === 'booked'): ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Annuler ce créneau ?');">
                                                        <input type="hidden" name="action" value="cancel">
                                                        <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                                                        <button class="btn btn-outline-warning" type="submit" title="Annuler">
                                                            <i class="fas fa-ban"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($apt['status'] === 'open'): ?>
                                                    <?php if (!empty($apt['recurrence_group_id']) && ($apt['recurrence_count'] ?? 0) > 1): ?>
                                                        <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer tous les créneaux de cette série (<?php echo $apt['recurrence_count']; ?> créneau(x)) ?');">
                                                            <input type="hidden" name="action" value="delete_recurrence_group">
                                                            <input type="hidden" name="recurrence_group_id" value="<?php echo htmlspecialchars($apt['recurrence_group_id'], ENT_QUOTES, 'UTF-8'); ?>">
                                                            <button class="btn btn-outline-danger" type="submit" title="Supprimer toute la série">
                                                                <i class="fas fa-trash-alt"></i> Tous
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" class="d-inline" onsubmit="return confirm('Supprimer ce créneau ?');">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="appointment_id" value="<?php echo $apt['id']; ?>">
                                                        <button class="btn btn-outline-danger" type="submit" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($apt['recurrence_group_id']) && ($apt['recurrence_count'] ?? 0) > 1): ?>
                                                <small class="text-muted d-block mt-1">
                                                    <i class="fas fa-redo"></i> Série récurrente (<?php echo $apt['recurrence_count']; ?> créneau(x))
                                                </small>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Calendar View -->
                    <div class="tab-pane fade" id="calendar-view" role="tabpanel">
                        <div id="calendar"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Prepare appointments data for FullCalendar
$calendarEvents = [];
foreach ($appointments as $apt) {
    $start = new DateTime($apt['start_time']);
    $end = new DateTime($apt['end_time']);
    
    $statusColors = [
        'open' => '#28a745',      // green
        'booked' => '#17a2b8',    // blue/cyan
        'cancelled' => '#6c757d', // gray
        'absent' => '#ffc107',    // yellow
    ];
    
    $title = $apt['course_title'] ? htmlspecialchars($apt['course_title'], ENT_QUOTES, 'UTF-8') : 'Créneau libre';
    if ($apt['enrolled_count'] > 0) {
        $title .= ' (' . $apt['enrolled_count'];
        if ($apt['max_students']) {
            $title .= '/' . $apt['max_students'];
        }
        $title .= ')';
    }
    
    $calendarEvents[] = [
        'id' => $apt['id'],
        'title' => $title,
        'start' => $start->format('Y-m-d\TH:i:s'),
        'end' => $end->format('Y-m-d\TH:i:s'),
        'color' => $statusColors[$apt['status']] ?? '#6c757d',
        'extendedProps' => [
            'status' => $apt['status'],
            'course_title' => $apt['course_title'] ?? '',
            'enrolled_count' => $apt['enrolled_count'] ?? 0,
            'max_students' => $apt['max_students'] ?? null,
            'recurrence_group_id' => $apt['recurrence_group_id'] ?? null,
            'recurrence_count' => $apt['recurrence_count'] ?? 0,
        ]
    ];
}
?>

<?php Layout::renderFooter(); ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Initialize FullCalendar
    const calendarEl = document.getElementById('calendar');
    let calendar = null;
    if (calendarEl) {
        calendar = new FullCalendar.Calendar(calendarEl, {
            initialView: 'timeGridWeek',
            locale: 'fr',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,timeGridWeek,timeGridDay'
            },
            slotMinTime: '07:00:00',
            slotMaxTime: '22:00:00',
            slotDuration: '00:30:00',
            allDaySlot: false,
            weekends: true,
            events: <?php echo json_encode($calendarEvents, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?>,
            eventClick: function(info) {
                // Show appointment details (can be enhanced with a modal)
                const event = info.event;
                const props = event.extendedProps;
                const statusLabels = {
                    'open': 'Libre',
                    'booked': 'Réservé',
                    'cancelled': 'Annulé',
                    'absent': 'Absent'
                };
                
                let message = `Créneau: ${event.title}\n`;
                message += `Statut: ${statusLabels[props.status] || 'Inconnu'}\n`;
                if (props.enrolled_count > 0) {
                    message += `Inscrits: ${props.enrolled_count}`;
                    if (props.max_students) {
                        message += ` / ${props.max_students}`;
                    }
                    message += '\n';
                }
                
                // You can replace this with a modal dialog
                alert(message);
            },
            height: 'auto',
            aspectRatio: 1.8,
        });
        
        calendar.render();
        
        // Update calendar size when tab is shown
        const calendarTab = document.getElementById('calendar-tab');
        if (calendarTab) {
            calendarTab.addEventListener('shown.bs.tab', function () {
                if (calendar) {
                    calendar.updateSize();
                }
            });
        }
    }

    // Recurrence form handling
    const repeatsCheck = document.getElementById('repeatsCheck');
    const recurrenceOptions = document.getElementById('recurrenceOptions');
    const repeatFrequency = document.getElementById('repeatFrequency');
    const repeatOnWeekDays = document.getElementById('repeatOnWeekDays');
    const endNever = document.getElementById('endNever');
    const endOn = document.getElementById('endOn');
    const endAfter = document.getElementById('endAfter');
    const repeatEndDate = document.getElementById('repeatEndDate');
    const repeatEndCount = document.getElementById('repeatEndCount');

    // Toggle recurrence options
    repeatsCheck.addEventListener('change', () => {
        recurrenceOptions.style.display = repeatsCheck.checked ? 'block' : 'none';
        if (repeatsCheck.checked) {
            // Show week days selector if frequency is week
            repeatOnWeekDays.style.display = repeatFrequency.value === 'week' ? 'block' : 'none';
        } else {
            // Reset form values when unchecked
            repeatFrequency.value = 'week';
            repeatInterval.value = '1';
            document.querySelectorAll('input[name="repeat_days[]"]').forEach(cb => cb.checked = false);
            endNever.checked = true;
            repeatEndDate.disabled = true;
            repeatEndCount.disabled = true;
        }
    });

    // Show/hide week days selector for weekly recurrence
    repeatFrequency.addEventListener('change', () => {
        repeatOnWeekDays.style.display = repeatFrequency.value === 'week' ? 'block' : 'none';
        if (repeatFrequency.value !== 'week') {
            document.querySelectorAll('input[name="repeat_days[]"]').forEach(cb => cb.checked = false);
        }
    });

    // Enable/disable end date input
    endOn.addEventListener('change', () => {
        repeatEndDate.disabled = !endOn.checked;
        if (endOn.checked) {
            // Set minimum date to tomorrow
            const tomorrow = new Date();
            tomorrow.setDate(tomorrow.getDate() + 1);
            repeatEndDate.min = tomorrow.toISOString().split('T')[0];
        }
    });

    // Enable/disable end count input
    endAfter.addEventListener('change', () => {
        repeatEndCount.disabled = !endAfter.checked;
    });

    endNever.addEventListener('change', () => {
        if (endNever.checked) {
            repeatEndDate.disabled = true;
            repeatEndCount.disabled = true;
        }
    });

    // Function to calculate and set end time based on course duration
    function updateEndTimeFromCourse() {
        const courseSelect = document.getElementById('courseSelect');
        const startTimeInput = document.querySelector('input[name="start_time"]');
        const endTimeInput = document.querySelector('input[name="end_time"]');
        
        if (!courseSelect || !startTimeInput || !endTimeInput) return;
        
        const selectedOption = courseSelect.options[courseSelect.selectedIndex];
        const duration = selectedOption ? parseInt(selectedOption.getAttribute('data-duration') || '0') : 0;
        
        if (duration > 0 && startTimeInput.value) {
            const startDate = new Date(startTimeInput.value);
            if (!isNaN(startDate.getTime())) {
                // Add duration in minutes
                const endDate = new Date(startDate.getTime() + duration * 60000);
                
                // Round minutes to nearest 5-minute increment
                const minutes = endDate.getMinutes();
                const roundedMinutes = Math.round(minutes / 5) * 5;
                endDate.setMinutes(roundedMinutes);
                endDate.setSeconds(0);
                endDate.setMilliseconds(0);
                
                // Format back to datetime-local format (YYYY-MM-DDTHH:mm)
                const year = endDate.getFullYear();
                const month = String(endDate.getMonth() + 1).padStart(2, '0');
                const day = String(endDate.getDate()).padStart(2, '0');
                const hours = String(endDate.getHours()).padStart(2, '0');
                const mins = String(endDate.getMinutes()).padStart(2, '0');
                endTimeInput.value = `${year}-${month}-${day}T${hours}:${mins}`;
            }
        }
    }

    // Set default day of week based on start date and update end time
    const startTimeInput = document.querySelector('input[name="start_time"]');
    if (startTimeInput) {
        startTimeInput.addEventListener('change', () => {
            if (startTimeInput.value && repeatFrequency.value === 'week') {
                const startDate = new Date(startTimeInput.value);
                const dayOfWeek = startDate.getDay(); // 0 = Sunday, 1 = Monday, etc.
                // Uncheck all first
                document.querySelectorAll('input[name="repeat_days[]"]').forEach(cb => cb.checked = false);
                // Check the corresponding day
                const dayCheckbox = document.querySelector(`input[name="repeat_days[]"][value="${dayOfWeek}"]`);
                if (dayCheckbox) {
                    dayCheckbox.checked = true;
                }
            }
            
            // Round minutes to nearest 5-minute increment
            if (startTimeInput.value) {
                const date = new Date(startTimeInput.value);
                const minutes = date.getMinutes();
                const roundedMinutes = Math.round(minutes / 5) * 5;
                date.setMinutes(roundedMinutes);
                date.setSeconds(0);
                date.setMilliseconds(0);
                
                // Format back to datetime-local format (YYYY-MM-DDTHH:mm)
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const hours = String(date.getHours()).padStart(2, '0');
                const mins = String(date.getMinutes()).padStart(2, '0');
                startTimeInput.value = `${year}-${month}-${day}T${hours}:${mins}`;
            }
            
            // Update end time if course is selected
            updateEndTimeFromCourse();
        });
    }

    // Update end time and course info when course is selected
    const courseSelect = document.getElementById('courseSelect');
    const courseInfoDisplay = document.getElementById('courseInfoDisplay');
    const courseTypeText = document.getElementById('courseTypeText');
    const courseMaxStudentsText = document.getElementById('courseMaxStudentsText');
    
    function updateCourseInfo() {
        if (!courseSelect || !courseInfoDisplay || !courseTypeText || !courseMaxStudentsText) return;
        
        const selectedOption = courseSelect.options[courseSelect.selectedIndex];
        if (!selectedOption || !selectedOption.value) {
            courseInfoDisplay.style.display = 'none';
            return;
        }
        
        const lessonType = selectedOption.getAttribute('data-lesson-type');
        const maxStudents = selectedOption.getAttribute('data-max-students');
        
        if (lessonType === 'individual') {
            courseTypeText.textContent = 'Type: Individuel';
            courseMaxStudentsText.textContent = '';
        } else if (lessonType === 'group') {
            courseTypeText.textContent = 'Type: Groupe';
            if (maxStudents && maxStudents !== '') {
                courseMaxStudentsText.textContent = ` (max ${maxStudents} étudiants)`;
            } else {
                courseMaxStudentsText.textContent = '';
            }
        }
        
        courseInfoDisplay.style.display = 'block';
    }
    
    if (courseSelect) {
        courseSelect.addEventListener('change', () => {
            updateEndTimeFromCourse();
            updateCourseInfo();
        });
    }

    // Round minutes to 5-minute increments for end time
    const endTimeInput = document.querySelector('input[name="end_time"]');
    if (endTimeInput) {
        endTimeInput.addEventListener('change', () => {
            if (endTimeInput.value) {
                const date = new Date(endTimeInput.value);
                const minutes = date.getMinutes();
                const roundedMinutes = Math.round(minutes / 5) * 5;
                date.setMinutes(roundedMinutes);
                date.setSeconds(0);
                date.setMilliseconds(0);
                
                // Format back to datetime-local format (YYYY-MM-DDTHH:mm)
                const year = date.getFullYear();
                const month = String(date.getMonth() + 1).padStart(2, '0');
                const day = String(date.getDate()).padStart(2, '0');
                const hours = String(date.getHours()).padStart(2, '0');
                const mins = String(date.getMinutes()).padStart(2, '0');
                endTimeInput.value = `${year}-${month}-${day}T${hours}:${mins}`;
            }
        });
    }
});
</script>
