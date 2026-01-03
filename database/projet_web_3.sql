-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 12, 2025 at 02:33 PM
-- Server version: 11.8.3-MariaDB-0+deb13u1 from Debian
-- PHP Version: 8.4.11

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `projet_web_3`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED DEFAULT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `status` enum('open','booked','cancelled','absent') NOT NULL DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `teacher_id`, `student_id`, `start_time`, `end_time`, `status`, `created_at`) VALUES
(1, 2, NULL, '2025-11-20 15:48:12', '2025-11-20 16:48:12', 'open', '2025-11-18 14:48:12'),
(2, 3, 4, '2025-11-21 15:48:12', '2025-11-21 16:48:12', 'booked', '2025-11-18 14:48:12');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `student_id` int(10) UNSIGNED NOT NULL,
  `teacher_id` int(10) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `student_id`, `teacher_id`, `rating`, `comment`, `created_at`) VALUES
(1, 4, 2, 5, 'Professeure très pédagogue, je recommande !', '2025-11-18 14:48:12');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(180) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student') NOT NULL DEFAULT 'student',
  `bio` text DEFAULT NULL,
  `hourly_rate` decimal(8,2) DEFAULT NULL,
  `status` enum('active','suspended') NOT NULL DEFAULT 'active',
  `verification_token` varchar(64) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `bio`, `hourly_rate`, `status`, `verification_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin Demo', 'admin@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'admin', NULL, NULL, 'active', NULL, '2025-11-18 14:48:12', NULL),
(2, 'Camille Dupont', 'camille.dupont@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'teacher', 'Pianiste diplômée, 10 ans d\'expérience.', 45.00, 'active', NULL, '2025-11-18 14:48:12', NULL),
(3, 'Hugo Martin', 'hugo.martin@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'teacher', 'Guitariste spécialisé en jazz.', 40.00, 'active', NULL, '2025-11-18 14:48:12', NULL),
(4, 'Léa Bernard', 'lea.bernard@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'student', NULL, NULL, 'active', NULL, '2025-11-18 14:48:12', NULL),
(5, 'Noah Petit', 'noah.petit@example.com', '$2y$12$rtUty4ZySqX.G.VSRNtuju11eBSDW4lGzEqEHInOjQG6IlgISyljm', 'student', NULL, NULL, 'active', NULL, '2025-11-18 14:48:12', NULL),
(6, 'Mon nom', 'idekbrosybau5@yopmail.com', '$2y$12$G5gaYDvH8odNiOE/dp70Se73xc9n8uPucPwDM.y68TrEWSjO6Nmmy', 'teacher', 'qdqw i love music', NULL, 'active', NULL, '2025-11-18 15:00:46', '2025-11-18 15:05:24'),
(7, 'AZDuazd Z YBAD', 'idekbrosybau6@yopmail.com', '$2y$12$xhhGDnxRUbWM2MSKwU442Oe35T.Kwo8vgagYD0xvufORlNUlOoECm', 'student', 'qdqw i love music', NULL, 'active', NULL, '2025-11-18 15:08:49', '2025-11-18 15:09:01'),
(8, 'Roman Caca', 'roman.caca@yopmail.com', '$2y$12$TJEGD5i.ZpxwaYPPxRbqsOWv/btHo7MacFd2wwOGBWqPBDkc8teIa', 'teacher', 'J\'aime je caca', NULL, 'active', NULL, '2025-11-18 15:18:19', '2025-11-18 15:18:37'),
(10, 'Antoine Ganeau', 'antoine.ganeau@epita.fr', '$2y$12$KyXBxyWJ5iO.YZP8IEMpuuiCLxpjfSx.1NpAFElljer7gjdmd//u2', 'student', '', NULL, 'active', NULL, '2025-12-12 13:23:17', '2025-12-12 13:23:31'),
(12, 'Yo Gurt', 'greuffiweufruppu-9839@yopmail.com', '$2y$12$SzfSgTNE/AXhwXGLhlMZgOVyjHk.0GQwPWjAlkJ67Fyfp6p2IKuce', 'student', 'yogurt', NULL, 'active', NULL, '2025-12-12 13:27:08', '2025-12-12 13:27:20'),
(14, 'Roman Pipi', 'roman.pipi@yopmail.com', '$2y$12$.mqqKRI6O09.1oYfKmUVBeW8hqOTl5l9FWJMH4wu9chMP.thVaeFK', 'student', '', NULL, 'active', NULL, '2025-12-12 13:30:16', '2025-12-12 13:30:28'),
(15, 'Ghadi Yammine', 'ghadiyammine2@gmail.com', '$2y$12$yS58xdGdgQOsltVk.7PalO./LohU1buZVwtd2anp3cXz5jDyuZ3Ta', 'teacher', 'Pianist', NULL, 'active', '2b2aa747a2bb239fce1b31a8e05fd335', '2025-12-12 13:30:45', NULL),
(16, 'YOLO', 'roman.morliere@epita.fr', '$2y$12$5imDrqSCg/fwjXdIc.HEFumrX1LES51uNfPqjnA8JTl5DPaTC9Jau', 'student', '', NULL, 'active', NULL, '2025-12-12 13:32:19', '2025-12-12 13:32:35'),
(18, 'Ghadi Yammine', 'ghadi989@yopmail.com', '$2y$12$iEB9JuzrVne1E6VfwCHK4.s8kbSXL.yq.6/MCTZY8UNVSlHzylkn6', 'teacher', 'Pianist', NULL, 'active', NULL, '2025-12-12 13:36:28', '2025-12-12 13:36:34'),
(19, 'dqwfeqhqefb qdq', 'idekbrosybau7@yopmail.com', '$2y$12$FmDOruKubzUPG9rViaYQvu1660E83ahga1NEBsQtES.Aig9kqY3aW', 'student', '', NULL, 'active', NULL, '2025-12-12 13:36:51', '2025-12-12 13:37:10'),
(20, 'Chris M.', 'cristian.mesina@epita.fr', '$2y$12$JUtRL4hHjU3S2JtCaSlUP.PCB5zskuspMi8.3Ik7lsWm6kjzfaxcS', 'teacher', 'Très compétent', NULL, 'active', NULL, '2025-12-12 13:39:43', '2025-12-12 13:40:19');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_teacher_time` (`teacher_id`,`start_time`),
  ADD KEY `fk_appointments_student` (`student_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_reviews_student` (`student_id`),
  ADD KEY `fk_reviews_teacher` (`teacher_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `fk_appointments_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_appointments_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_student` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
