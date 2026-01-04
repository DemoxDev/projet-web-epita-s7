<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../bootstrap.php';

use App\Models\UserModel;
use App\Models\ReviewModel;
use App\Includes\Layout;

$teacherId = $_GET['id'] ?? null;
if (!$teacherId) {
    header('Location: teachers_list.php');
    exit;
}

$userModel = new UserModel();
$teacher = $userModel->findById((int)$teacherId);

if (!$teacher || $teacher['role'] !== 'teacher') {
    header('Location: teachers_list.php');
    exit;
}

$reviewModel = new ReviewModel();
$reviews = $reviewModel->getReviewsByTeacherId((int)$teacherId);
$averageRating = $reviewModel->getAverageRatingByTeacherId((int)$teacherId);

$canLeaveReview = false;
if (!empty($_SESSION['user_id']) && $_SESSION['user_role'] === 'student') {
    $canLeaveReview = $reviewModel->hasStudentCompletedLessonWithTeacher((int)$_SESSION['user_id'], (int)$teacherId);
}


$pageTitle = 'Profil de ' . htmlspecialchars($teacher['name']);
Layout::renderHeader($pageTitle);
?>

<div class="container mt-5">
    <div class="row">
        <div class="col-md-8">
            <h1><?php echo htmlspecialchars($teacher['name']); ?></h1>
            <p class="lead"><?php echo htmlspecialchars($teacher['bio'] ?? 'Aucune biographie pour le moment.'); ?></p>

            <hr>

            <h3>Calendrier des disponibilités</h3>
            <div id="calendar"></div>

            <hr>

            <h3>Avis</h3>
            <?php if (!empty($reviews)): ?>
                <?php foreach ($reviews as $review): ?>
                    <div class="card mb-3">
                        <div class="card-body">
                            <h5 class="card-title">Note: <?php echo htmlspecialchars((string)$review['rating'], ENT_QUOTES, 'UTF-8'); ?>/5</h5>
                            <p class="card-text"><?php echo htmlspecialchars($review['comment']); ?></p>
                            <small class="text-muted">Par l'étudiant #<?php echo htmlspecialchars((string)$review['student_id'], ENT_QUOTES, 'UTF-8'); ?> le <?php echo date('d/m/Y', strtotime($review['created_at'])); ?></small>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>Aucun avis pour le moment.</p>
            <?php endif; ?>

            <hr>

            <?php if ($canLeaveReview): ?>
                <h4>Laissez un avis</h4>
                <form action="submit_review.php" method="POST">
                    <input type="hidden" name="teacher_id" value="<?php echo $teacherId; ?>">
                    <div class="mb-3">
                        <label for="rating" class="form-label">Note</label>
                        <select class="form-select" id="rating" name="rating" required>
                            <option value="5">5 - Excellent</option>
                            <option value="4">4 - Très bien</option>
                            <option value="3">3 - Bien</option>
                            <option value="2">2 - Passable</option>
                            <option value="1">1 - Insuffisant</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="comment" class="form-label">Commentaire</label>
                        <textarea class="form-control" id="comment" name="comment" rows="3" required></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary">Envoyer</button>
                </form>
            <?php elseif (!empty($_SESSION['user_id'])): ?>
                <p>Vous devez avoir terminé un cours avec ce professeur pour laisser un avis.</p>
            <?php else: ?>
                <p><a href="login.php">Connectez-vous</a> pour laisser un avis.</p>
            <?php endif; ?>

        </div>
        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Note moyenne</h5>
                    <p class="card-text display-4"><?php echo number_format($averageRating, 1); ?> / 5</p>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Booking Modal -->
<div class="modal fade" id="bookingModal" tabindex="-1" aria-labelledby="bookingModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="bookingModalLabel">Réserver un cours</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <p>Vous êtes sur le point de réserver un cours avec <?php echo htmlspecialchars($teacher['name']); ?>.</p>
        <p><strong>Date et heure:</strong> <span id="booking-time"></span></p>
        <input type="hidden" id="appointment-id" value="">
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" id="confirm-booking">Confirmer</button>
      </div>
    </div>
  </div>
</div>


<?php
Layout::renderFooter();
?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    var bookingModal = new bootstrap.Modal(document.getElementById('bookingModal'));
    var appointmentIdInput = document.getElementById('appointment-id');
    var bookingTimeSpan = document.getElementById('booking-time');

    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'timeGridWeek',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        events: 'get_appointments.php?teacher_id=<?php echo $teacherId; ?>',
        eventClick: function(info) {
            if (info.event.extendedProps.status === 'available') {
                appointmentIdInput.value = info.event.id;
                bookingTimeSpan.textContent = info.event.start.toLocaleString();
                bookingModal.show();
            }
        },
        eventDidMount: function(info) {
            if (info.event.extendedProps.status === 'booked') {
                info.el.style.backgroundColor = 'red';
                info.el.style.borderColor = 'red';
            }
        }
    });
    calendar.render();

    document.getElementById('confirm-booking').addEventListener('click', function() {
        var appointmentId = appointmentIdInput.value;
        fetch('book_slot.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                appointment_id: appointmentId
            }),
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Réservation confirmée!');
                calendar.refetchEvents();
                bookingModal.hide();
            } else {
                alert('Erreur: ' + data.message);
            }
        })
        .catch((error) => {
            console.error('Error:', error);
            alert('Une erreur est survenue.');
        });
    });
});
</script>
