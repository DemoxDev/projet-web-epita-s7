<?php
require_once __DIR__ . '/../bootstrap.php';

use App\Models\ReviewModel;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$studentId = $_SESSION['user_id'] ?? null;
$teacherId = $_POST['teacher_id'] ?? null;
$rating = $_POST['rating'] ?? null;
$comment = $_POST['comment'] ?? null;

if (!$studentId || !$teacherId || !$rating || !$comment) {
    // Or set a flash message
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

$reviewModel = new ReviewModel();

// Final check to ensure the student can leave a review
$canLeaveReview = $reviewModel->hasStudentCompletedLessonWithTeacher((int)$studentId, (int)$teacherId);

if (!$canLeaveReview) {
    // Or set a flash message
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

$reviewModel->create([
    'student_id' => (int)$studentId,
    'teacher_id' => (int)$teacherId,
    'rating' => (int)$rating,
    'comment' => $comment,
]);

// Redirect back to the teacher's profile
header('Location: teacher_profile.php?id=' . $teacherId);
exit;
