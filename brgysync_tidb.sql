-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 26, 2026 at 04:39 AM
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
-- Database: `brgysync`
--

-- --------------------------------------------------------

--
-- Table structure for table `barangays`
--

CREATE TABLE `barangays` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(120) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `barangays`
--

INSERT INTO `barangays` (`id`, `name`, `created_at`) VALUES
(1, 'Poblacion', '2026-12-25 14:52:11'),
(2, 'Amaga', '2026-12-25 14:52:11'),
(3, 'Tambis', '2026-12-25 14:52:11'),
(4, 'San Vicente', '2026-12-25 16:12:37'),
(5, 'Bahi', '2026-12-26 01:44:48'),
(6, 'Cabacungan', '2026-12-26 01:44:48'),
(7, 'Cambagang', '2026-12-26 01:44:48'),
(8, 'Causwagan', '2026-12-26 01:44:48'),
(9, 'Dapdap', '2026-12-26 01:44:48'),
(10, 'Dughan', '2026-12-26 01:44:48'),
(11, 'Gamut', '2026-12-26 01:44:48'),
(12, 'Guinhalinan', '2026-12-26 01:44:48'),
(13, 'Javier', '2026-12-26 01:44:48'),
(14, 'Kinayan', '2026-12-26 01:44:48'),
(15, 'Mamis', '2026-12-26 01:44:48'),
(16, 'Rizal', '2026-12-26 01:44:48'),
(17, 'San Jose', '2026-12-26 01:44:48'),
(18, 'San Roque', '2026-12-26 01:44:48'),
(19, 'Sua', '2026-12-26 01:44:48'),
(20, 'Sudlon', '2026-12-26 01:44:48'),
(21, 'Unidad', '2026-12-26 01:44:48'),
(22, 'Wakat', '2026-12-26 01:44:48');

-- --------------------------------------------------------

--
-- Table structure for table `brgysync_profiles`
--

CREATE TABLE `brgysync_profiles` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `barangay_id` int(11) NOT NULL,
  `role` enum('leader','member') NOT NULL DEFAULT 'member',
  `full_name` varchar(160) NOT NULL,
  `designation` varchar(32) NOT NULL DEFAULT 'Member',
  `norm_name` varchar(160) NOT NULL,
  `sex` varchar(16) NOT NULL DEFAULT '',
  `birth_date` date DEFAULT NULL,
  `purok` varchar(60) NOT NULL DEFAULT '',
  `household_no` varchar(60) NOT NULL DEFAULT '',
  `contact_no` varchar(40) NOT NULL DEFAULT '',
  `encoded_by` varchar(150) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brgysync_profiles`
--

INSERT INTO `brgysync_profiles` (`id`, `barangay_id`, `role`, `full_name`, `designation`, `norm_name`, `sex`, `birth_date`, `purok`, `household_no`, `contact_no`, `encoded_by`, `created_at`) VALUES
(1, 3, 'member', 'Juan Dela Cruz', 'Member', 'juan dela cruz', '', NULL, '', '', '', 'admin@brgysync.local', '2026-12-25 15:12:07'),
(3, 1, 'member', 'Ian Howard Aquino. Labendia', 'Leader', 'ian howard aquino labendia', '', NULL, '', '', '', '', '2026-12-25 16:25:08'),
(19, 2, 'member', 'Eduardo Cupin Jr.', 'Member', 'eduardo cupin jr', 'Male', NULL, '', '', '', '', '2026-12-25 16:54:30'),
(22, 2, 'member', 'March Michael Olbida', 'Member', 'march michael olbida', '', NULL, '', '', '', '', '2026-12-25 17:00:59'),
(26, 1, 'member', 'Quilvan Quirol Toledo', 'Member', 'quilvan quirol toledo', '', NULL, '', '', '', '', '2026-12-25 17:12:01'),
(27, 2, 'member', 'Dela Cruz, Marco Antonio', 'Member', 'dela cruz marco antonio', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(28, 2, 'member', 'Villanueva, Clarissa Mae', 'Member', 'villanueva clarissa mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(29, 2, 'member', 'Mendoza, Ruelito Jr.', 'Member', 'mendoza ruelito jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(30, 2, 'member', 'Navarro, Jerelyn Rose', 'Member', 'navarro jerelyn rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(31, 2, 'member', 'Santos, Gilbert Noel', 'Member', 'santos gilbert noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(32, 2, 'member', 'Bautista, Maricar Joy', 'Member', 'bautista maricar joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(33, 2, 'member', 'Ramos, Dennis Rey', 'Member', 'ramos dennis rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(34, 2, 'member', 'Castillo, Analyn Grace', 'Member', 'castillo analyn grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(35, 2, 'member', 'Soriano, Paolo Miguel', 'Member', 'soriano paolo miguel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(36, 2, 'member', 'Flores, Sheena Marie', 'Member', 'flores sheena marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(37, 5, 'member', 'Aquino, Roberto Carlos', 'Member', 'aquino roberto carlos', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(38, 5, 'member', 'Reyes, Kristine Joy', 'Member', 'reyes kristine joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(39, 5, 'member', 'Gonzales, Elmer John', 'Member', 'gonzales elmer john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(40, 5, 'member', 'Morales, Charlene Faith', 'Member', 'morales charlene faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(41, 5, 'member', 'Castro, Wilfredo Luis', 'Member', 'castro wilfredo luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(42, 5, 'member', 'Rivera, Rowena Mae', 'Member', 'rivera rowena mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(43, 5, 'member', 'Torres, Aldrin Paul', 'Member', 'torres aldrin paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(44, 5, 'member', 'Perez, Janice Anne', 'Member', 'perez janice anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(45, 5, 'member', 'Lopez, Carlo Vincent', 'Member', 'lopez carlo vincent', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(46, 5, 'member', 'Cruz, Melanie Rose', 'Member', 'cruz melanie rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(47, 6, 'member', 'Fernandez, Danilo Jose', 'Member', 'fernandez danilo jose', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(48, 6, 'member', 'Mercado, Hazel Ann', 'Member', 'mercado hazel ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(49, 6, 'member', 'Tolentino, Byron Keith', 'Member', 'tolentino byron keith', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(50, 6, 'member', 'Salazar, Divine Grace', 'Member', 'salazar divine grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(51, 6, 'member', 'Romero, Glenn Arthur', 'Member', 'romero glenn arthur', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(52, 6, 'member', 'Alcantara, Kimberly Joy', 'Member', 'alcantara kimberly joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(53, 6, 'member', 'Pascual, Jerome Neil', 'Member', 'pascual jerome neil', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(54, 6, 'member', 'Dizon, Michelle Mae', 'Member', 'dizon michelle mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(55, 6, 'member', 'Valenzuela, Nestor Ray', 'Member', 'valenzuela nestor ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(56, 7, 'member', 'Manalo, Eduardo Ben', 'Member', 'manalo eduardo ben', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(57, 7, 'member', 'Guevarra, Rosalie Ann', 'Member', 'guevarra rosalie ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(58, 7, 'member', 'Salvador, Marvin Dale', 'Member', 'salvador marvin dale', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(59, 7, 'member', 'De Leon, Clarizel Joy', 'Member', 'de leon clarizel joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(60, 7, 'member', 'Bernardo, Erwin Mark', 'Member', 'bernardo erwin mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(61, 7, 'member', 'Ocampo, Theresa Mae', 'Member', 'ocampo theresa mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(62, 7, 'member', 'Robles, Alvin Kent', 'Member', 'robles alvin kent', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(63, 7, 'member', 'Mariano, Joycelyn Ruth', 'Member', 'mariano joycelyn ruth', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(64, 7, 'member', 'Silvestre, Reynaldo Jr.', 'Member', 'silvestre reynaldo jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(65, 7, 'member', 'Padilla, Bernadette Faye', 'Member', 'padilla bernadette faye', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(66, 8, 'member', 'Aguilar, Ramonito Luis', 'Member', 'aguilar ramonito luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(67, 8, 'member', 'Caballes, Maribel Joy', 'Member', 'caballes maribel joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(68, 8, 'member', 'Espiritu, Noel Anthony', 'Member', 'espiritu noel anthony', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(69, 8, 'member', 'Cortez, Sheryl Mae', 'Member', 'cortez sheryl mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(70, 8, 'member', 'Domingo, Arnold Rex', 'Member', 'domingo arnold rex', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(71, 8, 'member', 'Macaraeg, Gina Rose', 'Member', 'macaraeg gina rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(72, 8, 'member', 'Sarmiento, Bryan Carlo', 'Member', 'sarmiento bryan carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(73, 8, 'member', 'Vergara, Arlene Faith', 'Member', 'vergara arlene faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(74, 8, 'member', 'Velasco, Hector John', 'Member', 'velasco hector john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(75, 8, 'member', 'Evangelista, Precious Ann', 'Member', 'evangelista precious ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(76, 9, 'member', 'Galvez, Romeo Paul', 'Member', 'galvez romeo paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(77, 9, 'member', 'Valencia, Jocelyn Mae', 'Member', 'valencia jocelyn mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(78, 9, 'member', 'Miranda, Adrianne Kyle', 'Member', 'miranda adrianne kyle', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(79, 9, 'member', 'Ortega, Christine Joy', 'Member', 'ortega christine joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(80, 9, 'member', 'Lim, Bernard Oliver', 'Member', 'lim bernard oliver', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(81, 9, 'member', 'Tan, Eunice Marie', 'Member', 'tan eunice marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(82, 9, 'member', 'Chua, Raymond Lee', 'Member', 'chua raymond lee', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(83, 9, 'member', 'Ong, Karen Grace', 'Member', 'ong karen grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(84, 9, 'member', 'Go, Kelvin Patrick', 'Member', 'go kelvin patrick', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(85, 9, 'member', 'Uy, Melissa Anne', 'Member', 'uy melissa anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(86, 10, 'member', 'Del Rosario, Edgar Allan', 'Member', 'del rosario edgar allan', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(87, 10, 'member', 'Palma, Raquel Joy', 'Member', 'palma raquel joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(88, 10, 'member', 'Herrera, Francis Noel', 'Member', 'herrera francis noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(89, 10, 'member', 'Gallardo, Cynthia Mae', 'Member', 'gallardo cynthia mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(90, 10, 'member', 'De Guzman, Rolando Jr.', 'Member', 'de guzman rolando jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(91, 10, 'member', 'Concepcion, Elaine Rose', 'Member', 'concepcion elaine rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(92, 10, 'member', 'Magno, Marlon Jude', 'Member', 'magno marlon jude', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(93, 10, 'member', 'Pineda, Donna Marie', 'Member', 'pineda donna marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(94, 10, 'member', 'Solis, Victoriano Rey', 'Member', 'solis victoriano rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(95, 10, 'member', 'Abad, Abigail Faith', 'Member', 'abad abigail faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(96, 11, 'member', 'Navarro, Ferdinand Cruz', 'Member', 'navarro ferdinand cruz', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(97, 11, 'member', 'Medina, Lorilyn Joy', 'Member', 'medina lorilyn joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(98, 11, 'member', 'Trinidad, Ruben Carlo', 'Member', 'trinidad ruben carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(99, 11, 'member', 'Zamora, Vanessa Mae', 'Member', 'zamora vanessa mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(100, 11, 'member', 'Angeles, Julius Caesar', 'Member', 'angeles julius caesar', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(101, 11, 'member', 'Recto, Dianne Grace', 'Member', 'recto dianne grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(102, 11, 'member', 'Pangilinan, Conrad Neil', 'Member', 'pangilinan conrad neil', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(103, 11, 'member', 'Suarez, Rowena Joy', 'Member', 'suarez rowena joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(104, 11, 'member', 'Cordero, Gregorio Mark', 'Member', 'cordero gregorio mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(105, 11, 'member', 'Mariano, Katrina Ann', 'Member', 'mariano katrina ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(106, 12, 'member', 'Bonifacio, Andresito Ray', 'Member', 'bonifacio andresito ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(107, 12, 'member', 'Jacinto, Amelia Rose', 'Member', 'jacinto amelia rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(108, 12, 'member', 'Mabini, Leandro John', 'Member', 'mabini leandro john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(109, 12, 'member', 'Luna, Patricia Mae', 'Member', 'luna patricia mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(110, 12, 'member', 'Rizal, Josefa Joy', 'Member', 'rizal josefa joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(111, 12, 'member', 'Del Pilar, Marcelo Luis', 'Member', 'del pilar marcelo luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(112, 12, 'member', 'Silang, Gabriela Anne', 'Member', 'silang gabriela anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(113, 12, 'member', 'Aguinaldo, Emilio Paul', 'Member', 'aguinaldo emilio paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(114, 12, 'member', 'Burgos, Mariano Rex', 'Member', 'burgos mariano rex', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(115, 12, 'member', 'Gomez, Trinidad Faith', 'Member', 'gomez trinidad faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(116, 13, 'member', 'Pascual, Gregorio Jr.', 'Member', 'pascual gregorio jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(117, 13, 'member', 'Ferrer, Marisol Joy', 'Member', 'ferrer marisol joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(118, 13, 'member', 'Castañeda, Oliver Kent', 'Member', 'casta eda oliver kent', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(119, 13, 'member', 'Roque, Pamela Ann', 'Member', 'roque pamela ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(120, 13, 'member', 'Peña, Samuelito Ray', 'Member', 'pe a samuelito ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(121, 13, 'member', 'David, Clarissa Joy', 'Member', 'david clarissa joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(122, 13, 'member', 'Sison, Armando Leo', 'Member', 'sison armando leo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(123, 13, 'member', 'Enriquez, Nadine Mae', 'Member', 'enriquez nadine mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(124, 13, 'member', 'Carreon, Dexter Paul', 'Member', 'carreon dexter paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(125, 13, 'member', 'Bautista, Hannah Grace', 'Member', 'bautista hannah grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(126, 14, 'member', 'Montenegro, Rafaelito Luis', 'Member', 'montenegro rafaelito luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(127, 14, 'member', 'Villareal, Cristina Mae', 'Member', 'villareal cristina mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(128, 14, 'member', 'Salazar, Erwin John', 'Member', 'salazar erwin john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(129, 14, 'member', 'Cabrera, Melody Joy', 'Member', 'cabrera melody joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(130, 14, 'member', 'Lozada, Percival Mark', 'Member', 'lozada percival mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(131, 14, 'member', 'Cañete, Evelyn Rose', 'Member', 'ca ete evelyn rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(132, 14, 'member', 'Galang, Lester Neil', 'Member', 'galang lester neil', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(133, 14, 'member', 'Imperial, Brenda Faye', 'Member', 'imperial brenda faye', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(134, 14, 'member', 'Natividad, Dominador Jr.', 'Member', 'natividad dominador jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(135, 14, 'member', 'Quintero, Rochelle Ann', 'Member', 'quintero rochelle ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(136, 15, 'member', 'Sandoval, Renato Carlo', 'Member', 'sandoval renato carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(137, 15, 'member', 'Yuson, Angelica Mae', 'Member', 'yuson angelica mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(138, 15, 'member', 'Cañizares, Wilfredo Rey', 'Member', 'ca izares wilfredo rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(139, 15, 'member', 'Tamayo, Rhea Joy', 'Member', 'tamayo rhea joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(140, 15, 'member', 'Barretto, Cedric Paul', 'Member', 'barretto cedric paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(141, 15, 'member', 'Alcaraz, Monique Anne', 'Member', 'alcaraz monique anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(142, 15, 'member', 'Beltran, Dante Miguel', 'Member', 'beltran dante miguel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(143, 15, 'member', 'Clemente, Sofia Marie', 'Member', 'clemente sofia marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(144, 15, 'member', 'Escudero, Jomar Noel', 'Member', 'escudero jomar noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(145, 15, 'member', 'Factuar, Tessa Grace', 'Member', 'factuar tessa grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(146, 1, 'member', 'Villamor, Arturo Ben', 'Member', 'villamor arturo ben', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(147, 1, 'member', 'Delgado, Marites Joy', 'Member', 'delgado marites joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(148, 1, 'member', 'Fuentes, Nelson Ray', 'Member', 'fuentes nelson ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(149, 1, 'member', 'Ibarra, Carmela Mae', 'Member', 'ibarra carmela mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(150, 1, 'member', 'Jocson, Roderick John', 'Member', 'jocson roderick john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(151, 1, 'member', 'Kintanar, Lucila Rose', 'Member', 'kintanar lucila rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(152, 1, 'member', 'Lacson, Gilbert Paul', 'Member', 'lacson gilbert paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(153, 1, 'member', 'Madrigal, Sherlyn Faith', 'Member', 'madrigal sherlyn faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(154, 1, 'member', 'Orozco, Harvey Mark', 'Member', 'orozco harvey mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(155, 1, 'member', 'Panganiban, Irene Joy', 'Member', 'panganiban irene joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(156, 16, 'member', 'Abella, Rodrigo Luis', 'Member', 'abella rodrigo luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(157, 16, 'member', 'Briones, Corazon Mae', 'Member', 'briones corazon mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(158, 16, 'member', 'Corpus, Jonathan Rey', 'Member', 'corpus jonathan rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(159, 16, 'member', 'Dantes, Shirley Anne', 'Member', 'dantes shirley anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(160, 16, 'member', 'Estrella, Nestor Paul', 'Member', 'estrella nestor paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(161, 16, 'member', 'Fajardo, Glenda Joy', 'Member', 'fajardo glenda joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(162, 16, 'member', 'Gamboa, Allan Jude', 'Member', 'gamboa allan jude', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(163, 16, 'member', 'Hilario, Miriam Rose', 'Member', 'hilario miriam rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(164, 16, 'member', 'Ignacio, Warren Kent', 'Member', 'ignacio warren kent', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(165, 16, 'member', 'Jimenez, Lydia Grace', 'Member', 'jimenez lydia grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(166, 17, 'member', 'Labendia, Reynaldo Cruz', 'Member', 'labendia reynaldo cruz', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(167, 17, 'member', 'Mangubat, Cynthia Joy', 'Member', 'mangubat cynthia joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(168, 17, 'member', 'Nepomuceno, Oscarito Jr.', 'Member', 'nepomuceno oscarito jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(169, 17, 'member', 'Olbida, Maricel Mae', 'Member', 'olbida maricel mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(170, 17, 'member', 'Paragas, Ferdinand Leo', 'Member', 'paragas ferdinand leo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(171, 17, 'member', 'Quiambao, Rosalinda Ann', 'Member', 'quiambao rosalinda ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(172, 17, 'member', 'Roldan, Eugene Mark', 'Member', 'roldan eugene mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(173, 17, 'member', 'Sta. Maria, Belinda Faith', 'Member', 'sta maria belinda faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(174, 17, 'member', 'Tañada, Lorenzo Ray', 'Member', 'ta ada lorenzo ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(175, 17, 'member', 'Umali, Agnes Marie', 'Member', 'umali agnes marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(176, 18, 'member', 'Verceles, Eduardo Noel', 'Member', 'verceles eduardo noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(177, 18, 'member', 'Wenceslao, Rowena Joy', 'Member', 'wenceslao rowena joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(178, 18, 'member', 'Ybañez, Danilo Paul', 'Member', 'yba ez danilo paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(179, 18, 'member', 'Zuñiga, Clarita Mae', 'Member', 'zu iga clarita mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(180, 18, 'member', 'Acuña, Percival John', 'Member', 'acu a percival john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(181, 18, 'member', 'Balaguer, Marisol Rose', 'Member', 'balaguer marisol rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(182, 18, 'member', 'Calixto, Henry Carlo', 'Member', 'calixto henry carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(183, 18, 'member', 'Dumlao, Gemma Anne', 'Member', 'dumlao gemma anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(184, 18, 'member', 'Erese, Rodolfo Jr.', 'Member', 'erese rodolfo jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(185, 18, 'member', 'Fojas, Nancy Grace', 'Member', 'fojas nancy grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(186, 4, 'member', 'Gatdula, Manuelito Ray', 'Member', 'gatdula manuelito ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(187, 4, 'member', 'Halili, Jocelyn Ann', 'Member', 'halili jocelyn ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(188, 4, 'member', 'Ilagan, Ruben Mark', 'Member', 'ilagan ruben mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(189, 4, 'member', 'Javier, Carmencita Joy', 'Member', 'javier carmencita joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(190, 4, 'member', 'Kalaw, Antonio Luis', 'Member', 'kalaw antonio luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(191, 4, 'member', 'Ledesma, Teresita Mae', 'Member', 'ledesma teresita mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(192, 4, 'member', 'Macapagal, Arnel Paul', 'Member', 'macapagal arnel paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(193, 4, 'member', 'Nolasco, Evelyn Joy', 'Member', 'nolasco evelyn joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(194, 4, 'member', 'Ople, Gerardo Noel', 'Member', 'ople gerardo noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(195, 4, 'member', 'Paloma, Regina Faith', 'Member', 'paloma regina faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(196, 19, 'member', 'Quijano, Ramon Carlo', 'Member', 'quijano ramon carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(197, 19, 'member', 'Rubio, Marilyn Rose', 'Member', 'rubio marilyn rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(198, 19, 'member', 'Samson, Virgilio Jr.', 'Member', 'samson virgilio jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(199, 19, 'member', 'Tiongco, Stella Mae', 'Member', 'tiongco stella mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(200, 19, 'member', 'Urbano, Bonifacio Rey', 'Member', 'urbano bonifacio rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(201, 19, 'member', 'Valerio, Helen Joy', 'Member', 'valerio helen joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(202, 19, 'member', 'Yap, Edmund Kevin', 'Member', 'yap edmund kevin', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(203, 19, 'member', 'Abalos, Josephine Anne', 'Member', 'abalos josephine anne', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(204, 19, 'member', 'Buenaventura, Conrad Luis', 'Member', 'buenaventura conrad luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(205, 19, 'member', 'Cariño, Dolores Grace', 'Member', 'cari o dolores grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(206, 20, 'member', 'De Mesa, Ricardo Paul', 'Member', 'de mesa ricardo paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(207, 20, 'member', 'Evaristo, Lorna Joy', 'Member', 'evaristo lorna joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(208, 20, 'member', 'Fuentebella, Mario John', 'Member', 'fuentebella mario john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(209, 20, 'member', 'Gonzaga, Fe Marie', 'Member', 'gonzaga fe marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(210, 20, 'member', 'Hermoso, Allan Carlo', 'Member', 'hermoso allan carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(211, 20, 'member', 'Inocencio, Delia Rose', 'Member', 'inocencio delia rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(212, 20, 'member', 'Jalandoni, Roberto Rey', 'Member', 'jalandoni roberto rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(213, 20, 'member', 'Lazo, Norma Mae', 'Member', 'lazo norma mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(214, 20, 'member', 'Magsaysay, Victor Noel', 'Member', 'magsaysay victor noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(215, 20, 'member', 'Nuñez, Carmen Faith', 'Member', 'nu ez carmen faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(216, 3, 'member', 'Ordoñez, Samuel Mark', 'Member', 'ordo ez samuel mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(217, 3, 'member', 'Pimentel, Grace Ann', 'Member', 'pimentel grace ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(218, 3, 'member', 'Quezada, Felixberto Jr.', 'Member', 'quezada felixberto jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(219, 3, 'member', 'Remigio, Elena Joy', 'Member', 'remigio elena joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(220, 3, 'member', 'Sotto, Tito Luis', 'Member', 'sotto tito luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(221, 3, 'member', 'Teodoro, Sonia Mae', 'Member', 'teodoro sonia mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(222, 3, 'member', 'Untalan, Dennis Carlo', 'Member', 'untalan dennis carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(223, 3, 'member', 'Villegas, Marivic Rose', 'Member', 'villegas marivic rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(224, 3, 'member', 'Yabut, Jaime Paul', 'Member', 'yabut jaime paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(225, 3, 'member', 'Zamora, Evelyn Joy', 'Member', 'zamora evelyn joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(226, 21, 'member', 'Alcala, Prospero Ray', 'Member', 'alcala prospero ray', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(227, 21, 'member', 'Banzon, Rebecca Mae', 'Member', 'banzon rebecca mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(228, 21, 'member', 'Cunanan, Arthur John', 'Member', 'cunanan arthur john', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(229, 21, 'member', 'Ebro, Danilo Noel', 'Member', 'ebro danilo noel', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(230, 21, 'member', 'Fortich, Milagros Rose', 'Member', 'fortich milagros rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(231, 21, 'member', 'Guzman, Renato Luis', 'Member', 'guzman renato luis', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(232, 21, 'member', 'Henson, Yolanda Grace', 'Member', 'henson yolanda grace', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(233, 21, 'member', 'Intengan, Benjamin Jr.', 'Member', 'intengan benjamin jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(234, 21, 'member', 'Juarez, Cynthia Ann', 'Member', 'juarez cynthia ann', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(235, 22, 'member', 'Kangleon, Ruperto Carlo', 'Member', 'kangleon ruperto carlo', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(236, 22, 'member', 'Laurel, Socorro Mae', 'Member', 'laurel socorro mae', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(237, 22, 'member', 'Morales, Isidro Paul', 'Member', 'morales isidro paul', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(238, 22, 'member', 'Neri, Pacita Joy', 'Member', 'neri pacita joy', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(239, 22, 'member', 'Osmeña, Sergio Jr.', 'Member', 'osme a sergio jr', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(240, 22, 'member', 'Puno, Luningning Rose', 'Member', 'puno luningning rose', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(241, 22, 'member', 'Quisumbing, Augusto Rey', 'Member', 'quisumbing augusto rey', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(242, 22, 'member', 'Roxas, Trinidad Marie', 'Member', 'roxas trinidad marie', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(243, 22, 'member', 'Salonga, Jovito Mark', 'Member', 'salonga jovito mark', 'Male', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(244, 22, 'member', 'Tuason, Aurora Faith', 'Member', 'tuason aurora faith', 'Female', NULL, '', '', '', '', '2026-12-26 02:31:20'),
(245, 6, 'member', 'Justher Jhon Javier', 'Member', 'justher jhon javier', 'Male', NULL, '', '', '', '', '2026-12-26 02:32:48');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `full_name`, `is_admin`, `created_at`) VALUES
(1, 'admin@brgysync.local', '$2y$10$FUzG.2yQOdrENfZE16F.deheSH.fNWuJkXM.BsLl9tTaMgl0ucJj6', 'BrgySync Admin', 1, '2026-12-25 15:09:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `barangays`
--
ALTER TABLE `barangays`
ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `brgysync_profiles`
--
ALTER TABLE `brgysync_profiles`
ADD UNIQUE KEY `uq_brgysync_global_norm_name` (`norm_name`),
  ADD KEY `fk_bp_barangay` (`barangay_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
ADD UNIQUE KEY `email` (`email`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `brgysync_profiles`
--
ALTER TABLE `brgysync_profiles`
  ADD CONSTRAINT `fk_bp_barangay` FOREIGN KEY (`barangay_id`) REFERENCES `barangays` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
