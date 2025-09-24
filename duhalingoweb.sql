-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 24, 2025 at 11:53 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `duhalingoweb`
--

-- --------------------------------------------------------

--
-- Table structure for table `achievements`
--

CREATE TABLE `achievements` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `badge` varchar(100) DEFAULT 'badge.png',
  `points_reward` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `achievements`
--

INSERT INTO `achievements` (`id`, `code`, `name`, `title`, `description`, `badge`, `points_reward`) VALUES
(1, 'QUIZ_NOVICE', 'Quiz Novice', 'Quiz Novice', 'Completed your first quiz!', 'badge.png', 10),
(2, 'QUIZ_PRO', 'Achievement QUIZ_PRO', 'Quiz Pro', 'Completed 10 quizzes!', 'badge.png', 50),
(3, 'QUIZ_MASTER', 'Achievement QUIZ_MASTER', 'Quiz Master', 'Completed 50 quizzes!', 'badge.png', 200),
(4, 'HARD_QUIZ_MASTER', 'Hard Quiz Master', 'Hard Quiz Master', 'Answer a hard quiz question correctly', 'master_badge.png', 50);

-- --------------------------------------------------------

--
-- Table structure for table `custom_lessons`
--

CREATE TABLE `custom_lessons` (
  `id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `content` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `student_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `evaluations`
--

CREATE TABLE `evaluations` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `comments` text DEFAULT NULL,
  `evaluation_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL,
  `module_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `content` text DEFAULT NULL,
  `quarter` enum('1','2','3','4') DEFAULT '1',
  `melc_code` varchar(50) DEFAULT NULL,
  `competency` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `module_id`, `title`, `content`, `quarter`, `melc_code`, `competency`) VALUES
(1, 1, 'Greetings and Introductions', 'Lesson on greetings, pronouns, and basic introductions', '1', 'MT1LC-Ia-b-1.1', NULL),
(2, 1, 'Family and Household Items', 'Lesson on family terms and household items', '1', 'MT1LC-Ia-b-1.2', NULL),
(3, 1, 'Questions and Imperatives', 'Lesson on basic questions and imperative sentences', '1', 'MT1LC-Ia-b-1.3', NULL),
(4, 2, 'Numbers and Sentence Structure', 'Lesson on numbers and basic sentence patterns', '2', 'MT1LC-IIa-b-2.1', NULL),
(5, 2, 'Verbs and Affixes', 'Lesson on verbs and affixes', '2', 'MT1LC-IIa-b-2.2', NULL),
(6, 3, 'Nouns and Noun Phrases', 'Lesson on nouns and noun phrase structure', '3', 'MT1LC-IIIa-b-3.1', NULL),
(7, 3, 'Adjectives and Descriptive Phrases', 'Lesson on adjectives and descriptive forms', '3', 'MT1LC-IIIa-b-3.2', NULL),
(8, 4, 'Interrogatives', 'Lesson on question words', '4', 'MT1LC-IVa-b-4.1', NULL),
(9, 4, 'Negatives', 'Lesson on negation', '4', 'MT1LC-IVa-b-4.2', NULL),
(10, 4, 'Time Expressions', 'Lesson on time-related words', '4', 'MT1LC-Va-b-5.1', NULL),
(11, 4, 'Food Vocabulary', 'Lesson on food-related words', '4', 'MT1LC-Va-b-5.2', NULL),
(12, 4, 'Colors', 'Lesson on basic colors', '4', 'MT1LC-Va-b-5.3', NULL),
(13, 4, 'Directional Words', 'Lesson on here, there, and location phrases', '4', 'MT1LC-Va-b-5.4', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `materials`
--

INSERT INTO `materials` (`id`, `title`, `file_path`) VALUES
(1, 'Sample Module', '../uploads/processed_SAMPLE PDF.pdf');

-- --------------------------------------------------------

--
-- Table structure for table `melc_progress`
--

CREATE TABLE `melc_progress` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `mastery_percentage` decimal(5,2) DEFAULT 0.00,
  `mastered` tinyint(1) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `melc_progress`
--

INSERT INTO `melc_progress` (`id`, `student_id`, `lesson_id`, `mastery_percentage`, `mastered`, `last_updated`) VALUES
(1, 1, 1, 100.00, 1, '2025-09-22 11:12:16');

-- --------------------------------------------------------

--
-- Table structure for table `melc_progress_backup`
--

CREATE TABLE `melc_progress_backup` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `mastery_percentage` decimal(5,2) DEFAULT 0.00,
  `mastered` tinyint(1) DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `teacher_id` int(11) NOT NULL,
  `quarter` enum('1','2','3','4') DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `modules`
--

INSERT INTO `modules` (`id`, `name`, `description`, `teacher_id`, `quarter`) VALUES
(1, 'Quarter 1', 'Greetings, family, and basic questions', 2, '1'),
(2, 'Quarter 2', 'Numbers, verbs, and sentence structure', 2, '2'),
(3, 'Quarter 3', 'Nouns, adjectives, and descriptive phrases', 2, '3'),
(4, 'Quarter 4', 'Questions, negatives, time, food, colors', 2, '4');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `student_id`, `message`, `created_at`) VALUES
(1, 1, 'You unlocked a new item: Retry Pass! 🎉', '2025-09-24 09:26:56');

-- --------------------------------------------------------

--
-- Table structure for table `question_attempts`
--

CREATE TABLE `question_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `attempt_id` int(11) NOT NULL,
  `selected_option` varchar(255) NOT NULL,
  `correct` tinyint(1) NOT NULL,
  `attempt_time` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_attempts`
--

INSERT INTO `question_attempts` (`id`, `student_id`, `quiz_id`, `attempt_id`, `selected_option`, `correct`, `attempt_time`) VALUES
(1, 1, 3, 1, 'A', 1, '2025-09-22 15:16:44'),
(2, 1, 3, 2, 'A', 1, '2025-09-22 15:28:17'),
(3, 1, 4, 3, 'D', 0, '2025-09-22 15:28:22'),
(4, 1, 3, 4, 'B', 0, '2025-09-22 15:48:08'),
(5, 1, 4, 5, 'C', 0, '2025-09-22 15:48:10'),
(6, 1, 4, 6, 'B', 0, '2025-09-22 16:46:06'),
(7, 1, 3, 7, 'B', 0, '2025-09-22 16:46:06'),
(8, 1, 1, 8, '0', 0, '2025-09-22 18:48:53'),
(9, 1, 2, 9, '0', 1, '2025-09-22 18:48:57'),
(10, 1, 1, 10, '0', 1, '2025-09-22 19:12:14'),
(11, 1, 2, 11, '0', 1, '2025-09-22 19:12:16'),
(12, 1, 1, 12, '0', 1, '2025-09-22 19:12:37'),
(13, 1, 2, 13, '0', 1, '2025-09-22 19:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `question` text NOT NULL,
  `options` text DEFAULT NULL,
  `correct_answer` varchar(255) NOT NULL,
  `difficulty` enum('easy','medium','hard') DEFAULT 'easy',
  `required_selections` int(11) NOT NULL DEFAULT 1,
  `points` int(11) NOT NULL DEFAULT 1,
  `image_url` varchar(255) DEFAULT NULL,
  `explanation` text DEFAULT NULL,
  `pass_threshold` int(11) NOT NULL DEFAULT 75,
  `question_type` enum('multiple_choice','true_false','drag_and_drop') NOT NULL DEFAULT 'multiple_choice',
  `module_id` int(11) DEFAULT NULL,
  `lesson_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`id`, `question`, `options`, `correct_answer`, `difficulty`, `required_selections`, `points`, `image_url`, `explanation`, `pass_threshold`, `question_type`, `module_id`, `lesson_id`) VALUES
(1, 'What is \"Good morning\"?', 'Maayong aga,Maayong hapon,Maayong gabi,Hello', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(2, 'Pronoun for \"I\"?', 'Ako,Ikaw,Siya,Kami', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(3, 'Word for \"mother\"?', 'Nanay,Tatay,Utod,Lola', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(4, 'Phrase for \"My house\"?', 'Akon balay,Ila balay,Imo balay,Atun balay', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(5, 'What does \"ngaa\" mean?', 'Why,Where,What,When', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(6, '\"Cook the fish!\"', 'Iluto mo ang isda!,Kaon isda,Indi pagluto ang isda,Luto bugas', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 1, 4),
(7, 'Word for \"one\"?', 'Isa,Duha,Tatlo,Apat', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 2, 4),
(8, 'Word for \"two\"?', 'Duha,Isa,Tatlo,Lima', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 2, 4),
(9, '\"luto\" means?', 'To cook,To eat,To walk,To sing', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 2, 4),
(10, '\"kaon\" means?', 'To eat,To cook,To drink,To play', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 2, 4),
(11, 'Affix \"um-\" indicates?', 'Actor focus,Object focus,Location focus,Instrumental', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 2, 4),
(12, 'Word for \"house\"?', 'Balay,Lamesa,Isda,Libro', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 4),
(13, 'Word for \"table\"?', 'Lamesa,Balay,Manok,Libro', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 4),
(14, 'Particle used for noun phrase?', 'ang,si,sa,nga', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 4),
(15, '\"mahal\" means?', 'Expensive,Cheap,Beautiful,Big', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 5),
(16, '\"barato\" means?', 'Cheap,Expensive,Ugly,Small', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 5),
(17, 'Adjective placement: \"Balay nga bag-o\"?', 'New house,Old house,Big house,Small house', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 3, 5),
(18, 'Word for \"Who\"?', 'Sin-o,Diin,Ano,Pila', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(19, 'Word for \"Where\"?', 'Diin,Sino,Ano,Kano', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(20, 'Word for \"Not\"?', 'Indi,Oo,Hindi,Wala', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(21, 'Sentence \"I will not cook\"?', 'Indi ako magluto,Magluto ako,Ako luto,Ako kaon', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(22, 'Word for \"Now\"?', 'Subong,Bwas,Karon,Udto', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(23, 'Word for \"Tomorrow\"?', 'Bwas,Subong,Karon,Gab-i', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(24, 'Word for \"Rice\"?', 'Bugas,Isda,Manok,Tinapay', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(25, 'Word for \"Chicken\"?', 'Manok,Bugas,Isda,Tinapay', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(26, 'Word for \"Red\"?', 'Pula,Asul,Itom,Putî', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(27, 'Word for \"Blue\"?', 'Asul,Pula,Itom,Putî', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(28, 'Word for \"here\"?', 'Diri,Didto,Diin,Sadtong', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(29, 'Word for \"there\" (near listener)?', 'Dira,Diri,Didto,Sadtong', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', 4, 5),
(30, 'What is \"Good morning\"?', 'Maayong aga,Maayong hapon,Maayong gabi,Hello', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(31, 'Pronoun for \"I\"?', 'Ako,Ikaw,Siya,Kami', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(32, 'Word for \"mother\"?', 'Nanay,Tatay,Utod,Lola', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(33, 'Phrase for \"My house\"?', 'Akon balay,Ila balay,Imo balay,Atun balay', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(34, 'What does \"ngaa\" mean?', 'Why,Where,What,When', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(35, '\"Cook the fish!\"', 'Iluto mo ang isda!,Kaon isda,Indi pagluto ang isda,Luto bugas', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(36, 'Word for \"one\"?', 'Isa,Duha,Tatlo,Apat', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(37, 'Word for \"two\"?', 'Duha,Isa,Tatlo,Lima', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(38, '\"luto\" means?', 'To cook,To eat,To walk,To sing', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(39, '\"kaon\" means?', 'To eat,To cook,To drink,To play', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(40, 'Affix \"um-\" indicates?', 'Actor focus,Object focus,Location focus,Instrumental', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(41, 'Word for \"house\"?', 'Balay,Lamesa,Isda,Libro', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(42, 'Word for \"table\"?', 'Lamesa,Balay,Manok,Libro', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(43, 'Particle used for noun phrase?', 'ang,si,sa,nga', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 4),
(44, '\"mahal\" means?', 'Expensive,Cheap,Beautiful,Big', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(45, '\"barato\" means?', 'Cheap,Expensive,Ugly,Small', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(46, 'Adjective placement: \"Balay nga bag-o\"?', 'New house,Old house,Big house,Small house', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(47, 'Word for \"Who\"?', 'Sin-o,Diin,Ano,Pila', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(48, 'Word for \"Where\"?', 'Diin,Sino,Ano,Kano', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(49, 'Word for \"Not\"?', 'Indi,Oo,Hindi,Wala', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(50, 'Sentence \"I will not cook\"?', 'Indi ako magluto,Magluto ako,Ako luto,Ako kaon', 'A', 'medium', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(51, 'Word for \"Now\"?', 'Subong,Bwas,Karon,Udto', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(52, 'Word for \"Tomorrow\"?', 'Bwas,Subong,Karon,Gab-i', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(53, 'Word for \"Rice\"?', 'Bugas,Isda,Manok,Tinapay', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(54, 'Word for \"Chicken\"?', 'Manok,Bugas,Isda,Tinapay', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(55, 'Word for \"Red\"?', 'Pula,Asul,Itom,Putî', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(56, 'Word for \"Blue\"?', 'Asul,Pula,Itom,Putî', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(57, 'Word for \"here\"?', 'Diri,Didto,Diin,Sadtong', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5),
(58, 'Word for \"there\" (near listener)?', 'Dira,Diri,Didto,Sadtong', 'A', 'easy', 1, 1, NULL, NULL, 75, 'multiple_choice', NULL, 5);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts`
--

CREATE TABLE `quiz_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` double NOT NULL,
  `percentage` double NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `quiz_attempts`
--

INSERT INTO `quiz_attempts` (`id`, `student_id`, `quiz_id`, `score`, `percentage`, `attempt_time`) VALUES
(1, 1, 3, 1, 100, '2025-09-22 07:16:44'),
(2, 1, 3, 1, 100, '2025-09-22 07:28:17'),
(3, 1, 4, 0, 0, '2025-09-22 07:28:22'),
(4, 1, 3, 0, 0, '2025-09-22 07:48:08'),
(5, 1, 4, 0, 0, '2025-09-22 07:48:10'),
(6, 1, 4, 0, 0, '2025-09-22 08:46:06'),
(7, 1, 3, 0, 0, '2025-09-22 08:46:06'),
(8, 1, 1, 0, 0, '2025-09-22 10:48:53'),
(9, 1, 2, 1, 100, '2025-09-22 10:48:57'),
(10, 1, 1, 1, 100, '2025-09-22 11:12:14'),
(11, 1, 2, 1, 100, '2025-09-22 11:12:16'),
(12, 1, 1, 1, 100, '2025-09-22 11:12:37'),
(13, 1, 2, 1, 100, '2025-09-22 11:12:39');

-- --------------------------------------------------------

--
-- Table structure for table `quiz_attempts_backup`
--

CREATE TABLE `quiz_attempts_backup` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shop_items`
--

CREATE TABLE `shop_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `type` enum('streak_shield','profile_theme','avatar_border','badge','powerup') NOT NULL,
  `cost` int(11) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `shop_items`
--

INSERT INTO `shop_items` (`id`, `name`, `type`, `cost`, `description`) VALUES
(1, 'Streak Shield', 'streak_shield', 20, 'Protects your learning streak.'),
(2, 'Retry Pass', 'powerup', 15, 'Retry a quiz for a better score.'),
(3, 'Hint Token', 'powerup', 10, 'Eliminate one wrong answer in quizzes.');

-- --------------------------------------------------------

--
-- Table structure for table `unlocked_achievements`
--

CREATE TABLE `unlocked_achievements` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `unlocked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unlocked_achievements`
--

INSERT INTO `unlocked_achievements` (`id`, `student_id`, `achievement_id`, `unlocked_at`) VALUES
(1, 1, 1, '2025-09-22 07:16:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('student','teacher','admin') NOT NULL DEFAULT 'student',
  `points` int(11) DEFAULT 0,
  `streak` int(11) DEFAULT 0,
  `streak_shields` int(11) DEFAULT 0,
  `completed_lessons` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_activity` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `points`, `streak`, `streak_shields`, `completed_lessons`, `created_at`, `last_activity`) VALUES
(1, 'Test User1', 'test@student.com', '$2y$10$SoUsECcQI4acAVW8hZGIeuBUp1.jJZRes1znxxOAxBJ2.8ag7OGSG', 'student', 45, 22, 0, 0, '2025-09-22 04:11:03', '2025-09-22 14:34:17'),
(2, 'Test1 User', 'test@teacher.com', '$2y$10$ldxCJp3rKSWP8J92ZyWgW.kRoekjzF.7qwLpGNBEY3WjsfZqudgVW', 'teacher', 0, 0, 0, 0, '2025-09-22 14:35:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users_roles`
--

CREATE TABLE `users_roles` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users_roles_backup`
--

CREATE TABLE `users_roles_backup` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_achievements`
--

CREATE TABLE `user_achievements` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `achievement_id` int(11) NOT NULL,
  `unlocked_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_achievements`
--

INSERT INTO `user_achievements` (`id`, `student_id`, `achievement_id`, `unlocked_at`) VALUES
(1, 1, 1, '2025-09-22 15:28:17');

-- --------------------------------------------------------

--
-- Table structure for table `user_inventory`
--

CREATE TABLE `user_inventory` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `acquired_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_inventory`
--

INSERT INTO `user_inventory` (`id`, `student_id`, `item_id`, `acquired_at`) VALUES
(1, 1, 2, '2025-09-24 09:26:56');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `achievements`
--
ALTER TABLE `achievements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `custom_lessons`
--
ALTER TABLE `custom_lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `custom_lessons_ibfk_2` (`student_id`);

--
-- Indexes for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `module_id` (`module_id`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `melc_progress`
--
ALTER TABLE `melc_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `melc_progress_backup`
--
ALTER TABLE `melc_progress_backup`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `question_attempts`
--
ALTER TABLE `question_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `quiz_id` (`quiz_id`),
  ADD KEY `attempt_id` (`attempt_id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quizzes_ibfk_1` (`module_id`),
  ADD KEY `quizzes_lesson_ibfk` (`lesson_id`);

--
-- Indexes for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `quiz_attempts_backup`
--
ALTER TABLE `quiz_attempts_backup`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `shop_items`
--
ALTER TABLE `shop_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `unlocked_achievements`
--
ALTER TABLE `unlocked_achievements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `users_roles`
--
ALTER TABLE `users_roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users_roles_backup`
--
ALTER TABLE `users_roles_backup`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `achievement_id` (`achievement_id`);

--
-- Indexes for table `user_inventory`
--
ALTER TABLE `user_inventory`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `item_id` (`item_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `achievements`
--
ALTER TABLE `achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `custom_lessons`
--
ALTER TABLE `custom_lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `evaluations`
--
ALTER TABLE `evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `melc_progress`
--
ALTER TABLE `melc_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `melc_progress_backup`
--
ALTER TABLE `melc_progress_backup`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `question_attempts`
--
ALTER TABLE `question_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `quiz_attempts_backup`
--
ALTER TABLE `quiz_attempts_backup`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shop_items`
--
ALTER TABLE `shop_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `unlocked_achievements`
--
ALTER TABLE `unlocked_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users_roles`
--
ALTER TABLE `users_roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users_roles_backup`
--
ALTER TABLE `users_roles_backup`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_achievements`
--
ALTER TABLE `user_achievements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user_inventory`
--
ALTER TABLE `user_inventory`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `custom_lessons`
--
ALTER TABLE `custom_lessons`
  ADD CONSTRAINT `custom_lessons_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `custom_lessons_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `evaluations`
--
ALTER TABLE `evaluations`
  ADD CONSTRAINT `evaluations_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `evaluations_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `melc_progress`
--
ALTER TABLE `melc_progress`
  ADD CONSTRAINT `melc_progress_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `melc_progress_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `question_attempts`
--
ALTER TABLE `question_attempts`
  ADD CONSTRAINT `question_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `question_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `question_attempts_ibfk_3` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_lesson_ibfk` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `quiz_attempts`
--
ALTER TABLE `quiz_attempts`
  ADD CONSTRAINT `quiz_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `quiz_attempts_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `unlocked_achievements`
--
ALTER TABLE `unlocked_achievements`
  ADD CONSTRAINT `unlocked_achievements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `unlocked_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users_roles`
--
ALTER TABLE `users_roles`
  ADD CONSTRAINT `users_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_achievements`
--
ALTER TABLE `user_achievements`
  ADD CONSTRAINT `user_achievements_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_achievements_ibfk_2` FOREIGN KEY (`achievement_id`) REFERENCES `achievements` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_inventory`
--
ALTER TABLE `user_inventory`
  ADD CONSTRAINT `user_inventory_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_inventory_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `shop_items` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
