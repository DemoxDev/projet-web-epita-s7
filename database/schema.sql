-- Database bootstrap for projet_web_3
DROP DATABASE IF EXISTS projet_web_3;
CREATE DATABASE projet_web_3 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE projet_web_3;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(180) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'teacher', 'student') NOT NULL DEFAULT 'student',
    bio TEXT NULL,
    hourly_rate DECIMAL(8,2) NULL,
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    password_reset_token VARCHAR(64) NULL,
    password_reset_expires_at DATETIME NULL,
    verification_token VARCHAR(64) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT UNSIGNED NOT NULL,
    student_id INT UNSIGNED NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME NOT NULL,
    status ENUM('open', 'booked', 'cancelled', 'absent') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_teacher_time (teacher_id, start_time),
    CONSTRAINT fk_appointments_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_appointments_student FOREIGN KEY (student_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    teacher_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reviews_student FOREIGN KEY (student_id) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_teacher FOREIGN KEY (teacher_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (name, email, password, role, bio, hourly_rate, status, verification_token)
VALUES
    ('Admin Demo', 'admin@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'admin', NULL, NULL, 'active', NULL),
    ('Camille Dupont', 'camille.dupont@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'teacher', 'Pianiste diplômée, 10 ans d''expérience.', 45.00, 'active', NULL),
    ('Hugo Martin', 'hugo.martin@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'teacher', 'Guitariste spécialisé en jazz.', 40.00, 'active', NULL),
    ('Léa Bernard', 'lea.bernard@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'student', NULL, NULL, 'active', NULL),
    ('Noah Petit', 'noah.petit@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'student', NULL, NULL, 'active', NULL);

-- Sample appointment slots
INSERT INTO appointments (teacher_id, student_id, start_time, end_time, status)
VALUES
    (2, NULL, DATE_ADD(NOW(), INTERVAL 2 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 2 DAY), INTERVAL 1 HOUR), 'open'),
    (3, 4, DATE_ADD(NOW(), INTERVAL 3 DAY), DATE_ADD(DATE_ADD(NOW(), INTERVAL 3 DAY), INTERVAL 1 HOUR), 'booked');

-- Sample review
INSERT INTO reviews (student_id, teacher_id, rating, comment)
VALUES
    (4, 2, 5, 'Professeure très pédagogue, je recommande !');
