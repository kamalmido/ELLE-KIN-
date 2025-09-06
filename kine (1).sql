-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : mer. 03 sep. 2025 à 00:25
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `kine`
--
CREATE DATABASE IF NOT EXISTS `kine` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `kine`;

-- --------------------------------------------------------

--
-- Structure de la table `bmi_history`
--

DROP TABLE IF EXISTS `bmi_history`;
CREATE TABLE `bmi_history` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `weight` float NOT NULL,
  `height` float NOT NULL,
  `bmi` float NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `diet`
--

DROP TABLE IF EXISTS `diet`;
CREATE TABLE `diet` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `poids` decimal(5,2) DEFAULT NULL,
  `taille` decimal(5,2) NOT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `regime` enum('normal','minceur','obesite') DEFAULT 'normal',
  `note` text DEFAULT NULL,
  `date_enreg` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `diet`
--

INSERT INTO `diet` (`id`, `patient_id`, `poids`, `taille`, `bmi`, `regime`, `note`, `date_enreg`) VALUES
(2, 10, 50.00, 1.00, 50.00, 'obesite', '', '2025-08-26 13:40:34'),
(3, 10, 40.00, 1.50, 17.78, 'minceur', '', '2025-08-26 13:44:56'),
(4, 4, 50.00, 1.60, 19.53, 'normal', '', '2025-08-26 13:52:08'),
(5, 4, 30.00, 1.00, 30.00, 'obesite', '', '2025-08-26 13:54:45'),
(16, 11, 80.00, 150.00, 35.56, 'obesite', '', '2025-08-26 18:21:38'),
(17, 11, 50.00, 180.00, 15.43, 'minceur', '', '2025-08-26 18:22:12'),
(18, 11, 20.00, 120.00, 13.89, 'minceur', 'PROGRAMME RéGEMME\\r\\n', '2025-08-29 23:21:41'),
(19, 3, 50.00, 150.00, 22.22, 'normal', '', '2025-08-29 23:24:08'),
(20, 3, 70.00, 150.00, 31.11, 'obesite', '0', '2025-08-29 23:25:26'),
(21, 3, 40.00, 150.00, 17.78, 'minceur', '', '2025-08-29 23:25:52'),
(22, 11, 70.00, 149.00, 31.53, 'obesite', '', '2025-09-01 14:14:11');

-- --------------------------------------------------------

--
-- Structure de la table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `tva_option` enum('0','9','19','9+19') DEFAULT '19',
  `tva9` decimal(10,2) GENERATED ALWAYS AS (case when `tva_option` in ('9','9+19') then round(`amount` * 0.09,2) else 0 end) STORED,
  `tva19` decimal(10,2) GENERATED ALWAYS AS (case when `tva_option` in ('19','9+19') then round(`amount` * 0.19,2) else 0 end) STORED,
  `total` decimal(10,2) GENERATED ALWAYS AS (round(`amount` + case when `tva_option` in ('9','9+19') then `amount` * 0.09 else 0 end + case when `tva_option` in ('19','9+19') then `amount` * 0.19 else 0 end,2)) STORED,
  `note` varchar(255) DEFAULT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `invoices`
--

INSERT INTO `invoices` (`id`, `patient_id`, `doctor_id`, `amount`, `tva_option`, `note`, `date_created`) VALUES
(2, 3, 1, 1500.00, '19', NULL, '2025-08-17 23:19:29'),
(3, 3, 1, 1500.00, '19', NULL, '2025-08-17 23:19:50');

-- --------------------------------------------------------

--
-- Structure de la table `medical_certificates`
--

DROP TABLE IF EXISTS `medical_certificates`;
CREATE TABLE `medical_certificates` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `content` mediumtext NOT NULL,
  `date_created` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `medical_certificates`
--

INSERT INTO `medical_certificates` (`id`, `patient_id`, `doctor_id`, `content`, `date_created`) VALUES
(3, 4, 1, '\r\n            <h5>Certificat médical</h5>\r\n            <p>Je soussigné(e), certifie avoir examiné <b>Nom Prénom</b>, âgé(e) de ___ ans, et déclare qu’il(elle) nécessite des séances de rééducation fonctionnelle.</p>\r\n            <p>Fait à ____________, le 2025-08-20.</p>\r\n            <p>Signature et cachet :</p>\r\n          ', '2025-08-19 22:45:03');

-- --------------------------------------------------------

--
-- Structure de la table `ordonnances`
--

DROP TABLE IF EXISTS `ordonnances`;
CREATE TABLE `ordonnances` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `doctor_name` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `date_ordonnance` date NOT NULL DEFAULT curdate(),
  `contenu` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `ordonnances`
--

INSERT INTO `ordonnances` (`id`, `patient_id`, `doctor_name`, `content`, `date_ordonnance`, `contenu`, `created_at`) VALUES
(1, 4, '', '', '2025-08-18', NULL, '2025-08-18 02:50:47'),
(2, 4, '', '', '2025-08-18', 'QXUHO^pkklwùlll\r\njHH\r\nkq\r\nkw\r\nlw;;lw\r\n,lknlk\r\nWNJw\r\nl,', '2025-08-18 02:51:29'),
(3, 4, 'Dr. hakima', 'erty\\r\\njk\\r\\nkkn\\r\\npl\\r\\nm\\r\\n', '2025-08-18', NULL, '2025-08-18 03:05:04');

-- --------------------------------------------------------

--
-- Structure de la table `patients`
--

DROP TABLE IF EXISTS `patients`;
CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `birthdate` date DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `cnas` varchar(50) DEFAULT NULL,
  `address` varchar(150) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `social_number` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `patients`
--

INSERT INTO `patients` (`id`, `first_name`, `last_name`, `birthdate`, `phone`, `cnas`, `address`, `created_at`, `social_number`) VALUES
(2, 'HAKIMA', 'MESKIN', '2000-08-15', '0795264392', '4567', 'ACHACHA', '2025-08-17 12:00:57', ''),
(3, 'msali', 'asma', '1982-03-12', '0795264392', '567', 'MOSTA', '2025-08-17 22:56:46', NULL),
(4, 'amara', 'hakima', '1999-08-18', '0655192931', '4567', 'SIDI LAKHDAR', '2025-08-17 23:25:43', '345'),
(8, 'ERT', 'XC', '2025-07-30', '345', NULL, NULL, '2025-08-24 11:22:59', NULL),
(10, 'SIRAJ', 'KRIM', '2004-10-20', '1234', NULL, NULL, '2025-08-24 13:34:28', NULL),
(11, 'AMINA', 'BENLI', '1993-12-12', '0777563889', NULL, NULL, '2025-08-26 17:18:41', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `reports`
--

DROP TABLE IF EXISTS `reports`;
CREATE TABLE `reports` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `content` mediumtext NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `reports`
--

INSERT INTO `reports` (`id`, `patient_id`, `type`, `title`, `content`, `created_at`) VALUES
(1, 4, 'rapport_med', 'Rapport médical', '<p><b>Patient:</b> hakima amara<br><b>Âge:</b> 26<br><b>Date:</b> 2025-08-20</p><p>... contenu original ...TRYESDRFYTGYUIHUJKL</p><p>JHGKFDSFGHJKL</p><p>KJHGFFGHJK</p><p>KJHGFGCHVBN</p><p>KUYTDSRDJK</p><p>UYTRSFGK</p><p>OLYUFDXCFGVBN</p><p>KJHCXCV?</p><p>LJRTYUK</p><p><br></p>', '2025-08-20 15:44:12'),
(3, 3, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> asma msali<br><b>Âge:</b> 43 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 12:21:37'),
(4, 3, 'rapport_med', 'Rapport médical', '\r\n<p><b>Nom et prénom:</b> asma msali<br><b>Âge:</b> 43 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par <br><br><br>___________________________ (description).</p>\r\n<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>\r\n<p><b>Examen clinique:</b><br>Signes vitaux:<br>- Température: __________<br>- Tension artérielle: __________<br>- Pouls: __________<br>Examen général: ___________________________</p>\r\n<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________<br>- Conseils au patient: ___________________________</p>\r\n<p> ___________________________ </p>\r\n<p><b>Conclusion :</b></p>\r\n<p>Signature et cachet: ___________________________</p>', '2025-08-24 12:26:11'),
(5, 3, 'rapport_kine', 'Rapport kinésithérapie', '\r\n<p><b>Nom et prénom:</b> asma msali<br><b>Âge:</b> 43 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par ___________________________ (description).</p>\r\n<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>\r\n<p><b>Examen clinique:</b></p>\r\n<ul><li>-</li><li>-</li><li>-</li></ul>\r\n<p>Examen général: ___________________________</p>\r\n<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________</p>\r\n<p><b>Traitement kinésithérapie :</b><br>Il s\'agit d\'un patient ...........   .....âgé(e) de  ......* ans, présentant une pathologie.......... nécessitant une prise en charge en kinésithérapie, notamment pour des troubles musculaires, articulaires ou neurologiques. La kinésithérapie vise à améliorer la mobilité, soulager la douleur, renforcer les muscles et rétablir les fonctions motrices altérées,  Un suivi régulier avec des exercices adaptés est indispensable pour optimiser la rééducation et la qualité de vie du patient.</p>\r\n<p>___________________________<br>Les séances incluent ___________________________ (exercices/techniques spécifiques).<br>Objectifs thérapeutiques: ___________________________.<br><br>Fréquence des séances: ___________________________.<br>Durée prévue du traitement: ___________________________.<br><br> ___________________________ &nbsp;&nbsp; ___________________________  &nbsp;&nbsp; ___________________________</p>\r\n<p>-conclusion : </p>\r\n<p><b>Médecin traitant ou thérapeute :</b> _<br>Signature et cachet:</p>', '2025-08-24 12:27:37'),
(6, 3, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> asma msali<br><b>Âge:</b> 43 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 12:31:57'),
(7, 3, 'orientation_med1', 'Lettre d’orientation médicale', '\r\n<p><b>Nom et prénom du patient:</b> asma msali<br><b>Âge:</b> 43 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour mon patient, ..........<br> âgé(e) de ........ ans, présentant une pathologie(........)<br> relevant de votre spécialité, nécessitant un bilan/expertise complémentaire.</p>\r\n<p>Ce patient suit actuellement un protocole de kinésithérapie pour .......<br>Malgré un suivi régulier, une prise en charge spécialisée est indispensable pour optimiser son traitement et adapter la rééducation.</p>\r\n<p>Je reste à votre disposition pour tout échange complémentaire et vous remercie par avance pour l’attention portée à ce dossier.</p>\r\n<p>Cordialement,</p>\r\n<p><b>Kinésithérapeute:</b> ________________________<br><b>Signature:</b> ________________________</p>', '2025-08-24 12:43:27'),
(8, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 13:35:14'),
(9, 10, 'orientation_med1', 'Lettre d’orientation médicale', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour mon patient, ..........<br> âgé(e) de ........ ans, présentant une pathologie(........)<br> relevant de votre spécialité, nécessitant un bilan/expertise complémentaire.</p>\r\n<p>Ce patient suit actuellement un protocole de kinésithérapie pour .......<br>Malgré un suivi régulier, une prise en charge spécialisée est indispensable pour optimiser son traitement et adapter la rééducation.</p>\r\n<p>Je reste à votre disposition pour tout échange complémentaire et vous remercie par avance pour l’attention portée à ce dossier.</p>\r\n<p>Cordialement,</p>\r\n<p><b>Kinésithérapeute:</b> ________________________<br><b>Signature:</b> ________________________</p>', '2025-08-24 13:37:37'),
(10, 10, 'orientation_med1', 'Lettre d’orientation médicale', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour mon patient, ..........<br> âgé(e) de ........ ans, présentant une pathologie(........)<br> relevant de votre spécialité, nécessitant un bilan/expertise complémentaire.</p>\r\n<p>Ce patient suit actuellement un protocole de kinésithérapie pour .......<br>Malgré un suivi régulier, une prise en charge spécialisée est indispensable pour optimiser son traitement et adapter la rééducation.</p>\r\n<p>Je reste à votre disposition pour tout échange complémentaire et vous remercie par avance pour l’attention portée à ce dossier.</p>\r\n<p>Cordialement,</p>\r\n<p><b>Kinésithérapeute:</b> ________________________<br><b>Signature:</b> ________________________</p>', '2025-08-24 13:39:27'),
(11, 10, 'rapport_med', 'Rapport médical', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par <br><br><br>___________________________ (description).</p>\r\n<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>\r\n<p><b>Examen clinique:</b><br>Signes vitaux:<br>- Température: __________<br>- Tension artérielle: __________<br>- Pouls: __________<br>Examen général: ___________________________</p>\r\n<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________<br>- Conseils au patient: ___________________________</p>\r\n<p> ___________________________ </p>\r\n<p><b>Conclusion :</b></p>\r\n<p>Signature et cachet: ___________________________</p>', '2025-08-24 13:44:25'),
(12, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 13:46:06'),
(13, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 13:46:37'),
(14, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 13:49:19'),
(15, 10, 'orientation_med2', 'Lettre d’orientation médicale', '\r\n<p><b>Nom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour ..............................<br>pour une consultation spécialisée/prise en charge spécifique relative à......<br>. Le patient présente *<br><br> nécessitant une expertise approfondie afin d’adapter le traitement ou poursuivre les investigations.</p>\r\n<p>Je vous remercie de bien vouloir prendre en charge ce dossier et reste à votre disposition pour tout complément d’information.</p>\r\n<p>Cordialement,</p>\r\n<p><b>Nom du médecin ou thérapeute :</b> ___________________________<br><b>Signature:</b> ___________________________</p>', '2025-08-24 13:56:09'),
(16, 10, 'orientation_med2', 'Lettre d’orientation médicale', '\r\n<p><b>Nom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour ..............................<br>pour une consultation spécialisée/prise en charge spécifique relative à......<br>. Le patient présente *<br><br> nécessitant une expertise approfondie afin d’adapter le traitement ou poursuivre les investigations.</p>\r\n<p>Je vous remercie de bien vouloir prendre en charge ce dossier et reste à votre disposition pour tout complément d’information.</p>\r\n<p>Cordialement,</p>\r\n<p><b>Signature:</b> </p>', '2025-08-24 14:03:30'),
(17, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n\r\n<p><b>Signature:</b> </p>', '2025-08-24 14:08:38'),
(18, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n\r\n<p><b>Signature:<br><br><br></b> </p>', '2025-08-24 14:10:27'),
(19, 10, 'rapport_med', 'Rapport médical', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par <br><br><br>___________________________ (description).</p>\r\n<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>\r\n<p><b>Examen clinique:</b><br>Signes vitaux:<br>- Température: __________<br>- Tension artérielle: __________<br>- Pouls: __________<br>Examen général: ___________________________</p>\r\n<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________<br>- Conseils au patient: ___________________________</p>\r\n<p> ___________________________ </p>\r\n<p><b>Conclusion :</b></p>\r\n<br><br><br>\r\n<p><b>Signature:</b> </p>', '2025-08-24 14:11:41'),
(20, 10, 'rapport_med', 'Rapport médical', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-08-24</p>\r\n<p><b>Diagnostic médical:</b><br>Le patient présente ___________________________ (nom de la maladie) depuis ___________________________ (durée). L’état actuel est caractérisé par <br><br><br>___________________________ (description).</p>\r\n<p><b>Antécédents médicaux:</b><br>Date d’apparition des symptômes: ___________________________<br>Traitements antérieurs: ___________________________</p>\r\n<p><b>Examen clinique:</b><br>Signes vitaux:<br>- Température: __________<br>- Tension artérielle: __________<br>- Pouls: __________<br>Examen général: ___________________________</p>\r\n<p><b>Recommandations:</b><br>- Suivi du traitement: ___________________________<br>- Examens complémentaires: ___________________________<br>- Conseils au patient: ___________________________</p>\r\n<p> ___________________________ </p>\r\n<p><b>Conclusion :</b></p>\r\n<br><br><br>\r\n<p><b>Signature:</b> </p>', '2025-08-24 14:12:34'),
(21, 11, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> BENLI AMINA<br><b>Âge:</b> 31 ans<br><b>Date:</b> 2025-08-30</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n\r\n<p><b>Signature:<br><br><br></b> </p>', '2025-08-29 22:15:52'),
(22, 10, 'orientation_kine', 'Lettre d’orientation kinésithérapeutes', '\r\n<p><b>Nom et prénom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n<p>Cher(e) collègue,</p>\r\n<p>Je vous contacte concernant notre patient commun, .....<br>présentant .....<br> Afin d’optimiser sa prise en charge, je propose de compléter le protocole de rééducation selon les étapes suivantes:</p>\r\n<ol>\r\n<li>Phase initiale: gestion de la douleur et réduction de l’inflammation par <i>[techniques spécifiques]</i>.</li>\r\n<li>Phase intermédiaire: restauration de la mobilité articulaire, travail en amplitude, exercices d’étirement.</li>\r\n<li>Phase avancée: renforcement musculaire ciblé et proprioception.</li>\r\n<li>Phase de retour fonctionnel: exercices de coordination et rééducation fonctionnelle adaptée aux activités quotidiennes ou sportives.</li>\r\n</ol>\r\n<p>Merci de m’indiquer vos observations et de me confirmer votre prise en charge pour assurer la continuité et la complémentarité du traitement.</p>\r\n<p>Bien cordialement,</p>\r\n\r\n<p><b>Signature:<br><br><br></b> </p>', '2025-09-01 13:16:49'),
(23, 10, 'orientation_med2', 'Lettre d’orientation médicale', '\r\n<p><b>Nom du patient:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n<p>Docteur,</p>\r\n<p>Je vous adresse ce jour ..............................<br>pour une consultation spécialisée/prise en charge spécifique relative à......<br>. Le patient présente *<br><br> nécessitant une expertise approfondie afin d’adapter le traitement ou poursuivre les investigations.</p>\r\n<p>Je vous remercie de bien vouloir prendre en charge ce dossier et reste à votre disposition pour tout complément d’information.</p>\r\n<p>Cordialement,</p>\r\n<br><br><br>\r\n<p><b>Signature:<br><br><br></b> </p>', '2025-09-01 14:56:28'),
(24, 10, 'rapport_Spécialiste', 'Rapport Spécialiste en gynécologie-obstétrique', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n    <p><b>À l’attention du Dr :</b> ........................................</p>\r\n    <p><b>Spécialiste en :</b> Gynécologie-Obstétrique</p>\r\n    <p>Chère consœur / Cher confrère,</p>\r\n    <p>Je vous adresse Madame <u>........................................</u>, âgée de <u>...... ans</u> pour un suivi spécialisé concernant un prolapsus génital associé à une incontinence urinaire.\r\n        </p><p>La patiente a bénéficié d’un programme de rééducation périnéale selon un plan musculaire rigoureux, effectué sur <u>.......... séances</u>. Les bilans post-rééducation montrent des améliorations significatives:\r\n    </p><ol><li>Amélioration de la tonicité et de l’endurance des muscles du plancher pelvien évaluée à <u>[exemple: 4/5]</u> sur l’échelle de contraction musculaire.</li>\r\n        <li>Diminution notable des épisodes d’incontinence urinaire, passant de <u>[x]</u> à <u>[y]</u> par jour/semaine.</li>\r\n        <li>Réduction du degré du prolapsus selon la classification POP-Q avec un meilleur soutien périnéal.</li>\r\n        <li>Meilleure qualité de vie rapportée par la patiente, notamment dans les activités quotidiennes et les efforts.</li>\r\n    </ol><p>Malgré ces progrès encourageants, la persistance de symptômes justifie une évaluation et prise en charge gynécologique approfondie, y compris un éventuel examen anatomique complémentaire et la discussion des options thérapeutiques adaptées</p>\r\n    <p>Je reste à votre disposition pour tout renseignement complémentaire.</p>\r\n    <p>Cordialement,</p>\r\n    <p><b>Dr. Meskine H.</b></p>\r\n\r\n<p><b>Signature:</b> </p>', '2025-09-01 14:57:31'),
(25, 10, 'rapport_Spécialiste', 'Rapport Spécialiste en gynécologie-obstétrique', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n    <p><b>À l’attention du Dr :</b> ........................................</p>\r\n    <p><b>Spécialiste en :</b> Gynécologie-Obstétrique</p>\r\n    <p>Chère consœur / Cher confrère,</p>\r\n    <p>Je vous adresse Madame <u>........................................</u>, âgée de <u>...... ans</u> pour un suivi spécialisé concernant un prolapsus génital associé à une incontinence urinaire.\r\n        </p><p>La patiente a bénéficié d’un programme de rééducation périnéale selon un plan musculaire rigoureux, effectué sur <u>.......... séances</u>. Les bilans post-rééducation montrent des améliorations significatives:\r\n    </p><ol><li>Amélioration de la tonicité et de l’endurance des muscles du plancher pelvien évaluée à <u>[exemple: 4/5]</u> sur l’échelle de contraction musculaire.</li>\r\n        <li>Diminution notable des épisodes d’incontinence urinaire, passant de <u>[x]</u> à <u>[y]</u> par jour/semaine.</li>\r\n        <li>Réduction du degré du prolapsus selon la classification POP-Q avec un meilleur soutien périnéal.</li>\r\n        <li>Meilleure qualité de vie rapportée par la patiente, notamment dans les activités quotidiennes et les efforts.</li>\r\n    </ol><p>Malgré ces progrès encourageants, la persistance de symptômes justifie une évaluation et prise en charge gynécologique approfondie, y compris un éventuel examen anatomique complémentaire et la discussion des options thérapeutiques adaptées</p>\r\n    <p>Je reste à votre disposition pour tout renseignement complémentaire.</p>\r\n    <p>Cordialement,</p>\r\n    <p><b>Dr. Meskine H.</b></p>\r\n\r\n<p><b>Signature:</b> </p>', '2025-09-01 15:07:24'),
(26, 10, 'rapport_Spécialiste', 'Rapport Spécialiste en gynécologie-obstétrique', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n    <p><b>À l’attention du Dr :</b> ........................................</p>\r\n    <p><b>Spécialiste en :</b> Gynécologie-Obstétrique</p>\r\n    <p>Chère consœur / Cher confrère,</p>\r\n    <p>Je vous adresse Madame <u>........................................</u>, âgée de <u>...... ans</u> pour un suivi spécialisé concernant un prolapsus génital associé à une incontinence urinaire.\r\n        </p><p>La patiente a bénéficié d’un programme de rééducation périnéale selon un plan musculaire rigoureux, effectué sur <u>.......... séances</u>. Les bilans post-rééducation montrent des améliorations significatives:\r\n    </p><ol><li>Amélioration de la tonicité et de l’endurance des muscles du plancher pelvien évaluée à <u>[exemple: 4/5]</u> sur l’échelle de contraction musculaire.</li>\r\n        <li>Diminution notable des épisodes d’incontinence urinaire, passant de <u>[x]</u> à <u>[y]</u> par jour/semaine.</li>\r\n        <li>Réduction du degré du prolapsus selon la classification POP-Q avec un meilleur soutien périnéal.</li>\r\n        <li>Meilleure qualité de vie rapportée par la patiente, notamment dans les activités quotidiennes et les efforts.</li>\r\n    </ol><p>Malgré ces progrès encourageants, la persistance de symptômes justifie une évaluation et prise en charge gynécologique approfondie, y compris un éventuel examen anatomique complémentaire et la discussion des options thérapeutiques adaptées</p>\r\n    <p>Je reste à votre disposition pour tout renseignement complémentaire.</p>\r\n    <p>Cordialement,</p>\r\n    <p><b>Dr. Meskine H.</b></p>\r\n\r\n<p><b>Signature:</b> </p>', '2025-09-01 15:11:57'),
(27, 10, 'rapport_Spécialiste', 'Rapport Spécialiste en gynécologie-obstétrique', '\r\n<p><b>Nom et prénom:</b> KRIM SIRAJ<br><b>Âge:</b> 20 ans<br><b>Date:</b> 2025-09-01</p>\r\n    <p><b>À l’attention du Dr :</b> ........................................</p>\r\n    <p><b>Spécialiste en :</b> Gynécologie-Obstétrique</p>\r\n    <p>Chère consœur / Cher confrère,</p>\r\n    <p>Je vous adresse Madame <u>........................................</u>, âgée de <u>...... ans</u> pour un suivi spécialisé concernant un prolapsus génital associé à une incontinence urinaire.\r\n        </p><p>La patiente a bénéficié d’un programme de rééducation périnéale selon un plan musculaire rigoureux, effectué sur <u>.......... séances</u>. Les bilans post-rééducation montrent des améliorations significatives:\r\n    </p><ol><li>Amélioration de la tonicité et de l’endurance des muscles du plancher pelvien évaluée à <u>[exemple: 4/5]</u> sur l’échelle de contraction musculaire.</li>\r\n        <li>Diminution notable des épisodes d’incontinence urinaire, passant de <u>[x]</u> à <u>[y]</u> par jour/semaine.</li>\r\n        <li>Réduction du degré du prolapsus selon la classification POP-Q avec un meilleur soutien périnéal.</li>\r\n        <li>Meilleure qualité de vie rapportée par la patiente, notamment dans les activités quotidiennes et les efforts.</li>\r\n    </ol><p>Malgré ces progrès encourageants, la persistance de symptômes justifie une évaluation et prise en charge gynécologique approfondie, y compris un éventuel examen anatomique complémentaire et la discussion des options thérapeutiques adaptées</p>\r\n    <p>Je reste à votre disposition pour tout renseignement complémentaire.</p>\r\n    <p>Cordialement,</p>\r\n  \r\n<p><b>Signature:</b> </p>', '2025-09-01 15:14:35');

-- --------------------------------------------------------

--
-- Structure de la table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `date_session` date NOT NULL,
  `prix_seance` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `sessions`
--

INSERT INTO `sessions` (`id`, `patient_id`, `date_session`, `prix_seance`) VALUES
(6, 4, '2025-08-19', 1000.00),
(7, 4, '2025-07-30', 500.00),
(8, 4, '2025-07-31', 500.00),
(9, 4, '2025-07-09', 700.00),
(10, 2, '2025-08-12', 23.00),
(11, 4, '2025-08-20', 600.00);

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('docteur','assistant','secretaire','gardien') DEFAULT 'docteur',
  `full_name` varchar(100) DEFAULT NULL,
  `salaire` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`, `salaire`, `created_at`) VALUES
(1, 'docteur', '123456', 'docteur', 'DR.M.HAKIMA', 0.00, '2025-08-16 14:01:27'),
(2, 'ALI daib', '$2y$10$AxmAdtMnH6fBo3XWojT15u4HNOlBYyVV5WDJPyq1AZUGjpe4Qo5Oa', 'secretaire', '', 0.00, '2025-08-17 12:21:14'),
(5, 'miloud', '$2y$10$RTTdutrWaKe7797PRWjdwuYSaNJE63HfOEXRpL06M.H8vn4QsPlSi', 'gardien', 'MESKIN MILOUD', 250000.00, '2025-08-24 14:43:06');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `bmi_history`
--
ALTER TABLE `bmi_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Index pour la table `diet`
--
ALTER TABLE `diet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Index pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Index pour la table `medical_certificates`
--
ALTER TABLE `medical_certificates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Index pour la table `ordonnances`
--
ALTER TABLE `ordonnances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Index pour la table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `reports`
--
ALTER TABLE `reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Index pour la table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `bmi_history`
--
ALTER TABLE `bmi_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `diet`
--
ALTER TABLE `diet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT pour la table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `medical_certificates`
--
ALTER TABLE `medical_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `ordonnances`
--
ALTER TABLE `ordonnances`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `reports`
--
ALTER TABLE `reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT pour la table `sessions`
--
ALTER TABLE `sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `bmi_history`
--
ALTER TABLE `bmi_history`
  ADD CONSTRAINT `bmi_history_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `diet`
--
ALTER TABLE `diet`
  ADD CONSTRAINT `diet_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `invoices_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `medical_certificates`
--
ALTER TABLE `medical_certificates`
  ADD CONSTRAINT `medical_certificates_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `medical_certificates_ibfk_2` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ordonnances`
--
ALTER TABLE `ordonnances`
  ADD CONSTRAINT `ordonnances_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `reports`
--
ALTER TABLE `reports`
  ADD CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `sessions`
--
ALTER TABLE `sessions`
  ADD CONSTRAINT `sessions_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
