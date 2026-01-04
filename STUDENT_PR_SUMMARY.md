# Pull Request Summary: Implementation of "Phase 3 – Student Features"

This document outlines the changes made to implement the student-facing features for the music class marketplace project, including teacher discovery, a booking system, a student dashboard, and a review system.

---

## 1. Database Model Changes (`models/` directory)

### `models/UserModel.php`
- **Added `findByRole(string $role): array`**:
  - **What**: A new public method to fetch a list of users based on their specified role (e.g., 'teacher').
  - **Why**: Essential for populating the list of available teachers in `teachers_list.php`.
- **Added `findById(int $id): ?array`**:
  - **What**: A new public method to retrieve a single user's details by their unique ID.
  - **Why**: Necessary for displaying specific teacher profiles in `teacher_profile.php`.

### `models/AppointmentModel.php`
- **Added `book(int $appointmentId, int $studentId): bool`**:
  - **What**: Implemented the core booking logic. This method takes an appointment ID and a student ID, verifies the slot's availability ('open' status), and then updates the appointment's status to 'booked' and assigns the `student_id`. It uses a database transaction to ensure atomicity and data integrity.
  - **Why**: Provides the backend functionality for students to reserve a teacher's available slot.
- **Added `findByStudent(int $studentId): array`**:
  - **What**: A new public method to retrieve all appointments (both past and future) associated with a given student ID. It also joins with the `users` table to fetch the teacher's name.
  - **Why**: Powers the "My Schedule" page for students, allowing them to see their entire class history.
- **Added `findUpcomingByStudent(int $studentId, int $limit = 3): array`**:
  - **What**: A more specific method to fetch a limited number (defaulting to 3) of upcoming, *booked* appointments for a student.
  - **Why**: Designed to provide a concise summary of a student's next classes on their personalized dashboard.

### `models/ReviewModel.php` (New File)
- **Created `models/ReviewModel.php`**: This new model encapsulates all database interactions related to reviews.
  - **`getReviewsByTeacherId(int $teacherId): array`**: Fetches all reviews submitted for a specific teacher.
  - **`getAverageRatingByTeacherId(int $teacherId): float`**: Calculates and returns the average rating for a given teacher.
  - **`create(array $data): int`**: Inserts a new review record into the database, storing the student ID, teacher ID, rating, and comment.
  - **`hasStudentCompletedLessonWithTeacher(int $studentId, int $teacherId): bool`**: Checks if a specified student has a completed (booked status, and end time in the past) lesson with a particular teacher.
  - **Why**: Provides all necessary data access for displaying reviews, submitting new reviews, and enforcing the review submission logic constraint.

---

## 2. Public-Facing Pages (`public/` directory)

### `public/teachers_list.php` (New File)
- **What**: A new page to display a browsable list of all available teachers registered in the system. Each teacher is presented with their name, a snippet of their bio, and a link to their detailed profile.
- **Why**: Implements the "Teacher Discovery" requirement.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()` for proper PHP strict typing and session handling, and uses `App\Includes\Layout` for consistent header/footer rendering. Added a security check to redirect unauthenticated users to the login page.

### `public/teacher_profile.php` (New File - extensively modified logic)
- **What**: This page displays the detailed profile of a specific teacher. It now includes:
  - The teacher's bio.
  - A FullCalendar instance showing the teacher's available and booked time slots.
  - A booking modal that appears when a student clicks on an available slot, allowing them to confirm and book the lesson.
  - A section dedicated to displaying reviews left by students, along with the teacher's average rating.
  - A conditional form for submitting a new review, which only appears if the logged-in student has completed a lesson with that teacher.
- **Why**: Central to the "Teacher Discovery", "Booking System", and "Review System" requirements.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()`, and uses `App\Includes\Layout` for rendering.

### `public/get_appointments.php` (New File)
- **What**: An API endpoint designed to be called by FullCalendar's `events` source. It fetches appointment data for a given teacher ID and returns it in a JSON format that FullCalendar understands. It distinguishes between 'available' and 'booked' slots.
- **Why**: Provides the dynamic data necessary for FullCalendar to display a teacher's schedule on their profile page.

### `public/book_slot.php` (New File)
- **What**: An API endpoint that handles AJAX POST requests for booking an appointment. It receives the `appointment_id` and the `student_id` (from the session), attempts to book the slot via `AppointmentModel->book()`, and returns a JSON response indicating success or failure.
- **Why**: Implements the backend processing for the student booking system.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()`.

### `public/my_schedule.php` (New File)
- **What**: A new page for the student dashboard displaying a table of all the student's scheduled lessons, both past and upcoming.
- **Features**: For upcoming booked lessons, a "Signaler une absence" (Signal Absence) button is provided, which, when clicked, updates the appointment's status to 'absent'.
- **Why**: Addresses the "Student Dashboard" requirement for managing personal schedules.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()`, and uses `App\Includes\Layout` for rendering.

### `public/submit_review.php` (New File)
- **What**: A dedicated script to process the review submission form. It receives POST data, validates it, checks the logic constraint (student completed lesson), and then creates a new review entry using `ReviewModel->create()`.
- **Why**: Handles the backend processing for the review submission feature.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()`.

### `public/student_dashboard.php` (New File)
- **What**: A personalized dashboard for students. It displays a welcome message, a summary of their next few upcoming classes, and quick action cards linking to "Voir les professeurs" and "Gérer mon planning".
- **Why**: Provides a central landing page and overview for students.
- **Enhancements**: Includes `declare(strict_types=1);` and `session_start()`, and uses `App\Includes\Layout` for rendering.

### `public/dashboard.php` (Modified)
- **What**: Transformed into a role-based redirection hub. Instead of displaying generic content, it now checks the `$_SESSION['user_role']` and redirects teachers to `teacher_dashboard.php` and students to `student_dashboard.php`.
- **Why**: Ensures users are directed to the most relevant dashboard experience immediately after login.

---

## 3. Core Application Changes

### `Includes/header.php` (Modified)
- **What**: The main navigation bar was updated.
- **Enhancements**: Added new navigation links for "Nos professeurs" (`/public/teachers_list.php`) and "Mon planning" (`/public/my_schedule.php`). These links are conditionally displayed only for logged-in users.
- **Why**: Improves navigation for students to access the new features.

### `bootstrap.php` (Modified)
- **What**: Added `define('BOOTSTRAP_LOADED', true);` as the first line after `<?php`.
- **Why**: This constant acts as a flag for controller files. It prevents their top-level router logic from executing when the controller files are merely included (e.g., when a controller class is instantiated by the autoloader), thus avoiding unintended errors like "Invalid action specified".

---

## 4. Debugging & Refinement Summary

During the implementation, several critical issues were identified and resolved:

-   **Initial "Invalid action specified" on `teacher_dashboard.php`**: This was due to the `AppointmentController.php`'s top-level router logic running unintentionally when the file was included. This was resolved by adding the `BOOTSTRAP_LOADED` constant in `bootstrap.php` and conditioning the router's execution on `!defined('BOOTSTRAP_LOADED')`.
-   **Infinite Login Redirect Loop for Students**: Occurred because `student_dashboard.php` attempted to access `$_SESSION` variables *before* `session_start()` was called. Fixed by ensuring `session_start()` is called at the very beginning of the script.
-   **Blank Pages on Student-facing Features**: Caused by a PHP parse error where `declare(strict_types=1);` was placed after `session_start()`. PHP's `declare` directive must be the absolute first statement. This was corrected.
-   **"Failed to open stream: No such file or directory" for header/footer**: Encountered when direct `include __DIR__ . '/../Includes/header.php'` statements were used in new files. This was resolved by consistently adopting the project's existing `App\Includes\Layout::renderHeader()` and `App\Includes\Layout::renderFooter()` methods for rendering page structure.
-   **Missing CSS/JS**: A consequence of the header/footer include failures, resolved by using the `Layout` class.
-   **Proactive Session Handling**: Applied `declare(strict_types=1);` and `session_start()` to all new user-facing PHP scripts (`teachers_list.php`, `teacher_profile.php`, `my_schedule.php`, `submit_review.php`, `book_slot.php`, `student_dashboard.php`) for consistency, security, and to prevent future session-related issues.

---

This comprehensive set of changes fully implements the "Phase 3 – Features élève" requirements while striving to maintain consistency with existing project architecture and conventions.
