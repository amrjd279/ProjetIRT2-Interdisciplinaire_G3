-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3307
-- Generation Time: Dec 16, 2026 at 09:40 AM
-- Server version: 11.4.14-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `gestion_stock`
--

-- --------------------------------------------------------

--
-- Table structure for table `commandes`
--

DROP TABLE IF EXISTS `commandes`;
CREATE TABLE IF NOT EXISTS `commandes` (
  `id_commande` int(11) NOT NULL AUTO_INCREMENT,
  `id_groupe` int(11) NOT NULL,
  `id_utilisateur_createur` int(11) NOT NULL,
  `id_statut` int(11) NOT NULL DEFAULT 1,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_modification` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `date_reception` datetime DEFAULT NULL,
  PRIMARY KEY (`id_commande`),
  KEY `fk_commande_groupe` (`id_groupe`),
  KEY `fk_commande_createur` (`id_utilisateur_createur`),
  KEY `fk_commande_statut` (`id_statut`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `commandes`
--

INSERT INTO `commandes` (`id_commande`, `id_groupe`, `id_utilisateur_createur`, `id_statut`, `date_creation`, `date_modification`, `date_reception`) VALUES
(9, 1, 1, 1, '2026-12-16 08:38:05', NULL, NULL),
(10, 1, 1, 1, '2026-12-16 08:38:05', NULL, NULL),
(11, 1, 1, 1, '2026-12-16 08:38:05', NULL, NULL),
(12, 1, 1, 1, '2026-12-16 08:38:05', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `composants`
--

DROP TABLE IF EXISTS `composants`;
CREATE TABLE IF NOT EXISTS `composants` (
  `id_composant` varchar(10) NOT NULL,
  `reference` varchar(50) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `famille` varchar(50) NOT NULL,
  `quantite_stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quantite_reservee` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `emplacement` varchar(100) NOT NULL,
  PRIMARY KEY (`id_composant`),
  UNIQUE KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `composants`
--

INSERT INTO `composants` (`id_composant`, `reference`, `libelle`, `famille`, `quantite_stock`, `quantite_reservee`, `emplacement`) VALUES
('COM-01', 'CAP-A', 'Capteur de proximité à sortie numérique', 'capteurs', 12, 0, 'Tiroir A01'),
('COM-02', 'CAP-B', 'Capteur de proximité à sortie analogique', 'capteurs', 24, 0, 'Tiroir A02'),
('COM-03', 'MIC-U', 'Carte microcontrôleur USB', 'cartes', 16, 0, 'Tiroir B01'),
('COM-04', 'RES-220', 'Résistance 220 ohms', 'passifs', 180, 0, 'Tiroir C01'),
('COM-05', 'CAB-01', 'Câble de test', 'connectique', 36, 0, 'Tiroir D01'),
('COM-06', 'CAP-T01', 'Capteur de température I2C', 'capteurs', 24, 0, 'Tiroir A03'),
('COM-07', 'CAP-L01', 'Capteur de luminosité', 'capteurs', 19, 0, 'Tiroir A04'),
('COM-08', 'CAP-D01', 'Module de distance', 'capteurs', 20, 0, 'Tiroir A05'),
('COM-09', 'CAP-H01', 'Capteur humidité et température', 'capteurs', 18, 0, 'Tiroir A06'),
('COM-10', 'MIC-W', 'Carte microcontrôleur Wi-Fi', 'cartes', 15, 0, 'Tiroir B02'),
('COM-11', 'CAR-P01', 'Platine d’essai 400 points', 'cartes', 28, 0, 'Tiroir B03'),
('COM-12', 'CAR-P02', 'Platine d’essai 830 points', 'cartes', 16, 0, 'Tiroir B04'),
('COM-13', 'RES-330', 'Résistance 330 ohms', 'passifs', 160, 0, 'Tiroir C02'),
('COM-14', 'RES-1K', 'Résistance 1 kiloohm', 'passifs', 220, 0, 'Tiroir C03'),
('COM-15', 'RES-10K', 'Résistance 10 kiloohms', 'passifs', 200, 0, 'Tiroir C04'),
('COM-16', 'COND-100N', 'Condensateur 100 nF', 'passifs', 130, 0, 'Tiroir C05'),
('COM-17', 'COND-10U', 'Condensateur 10 μF', 'passifs', 95, 0, 'Tiroir C06'),
('COM-18', 'CAB-MM', 'Lot de dix fils mâle-mâle', 'connectique', 42, 0, 'Tiroir D02'),
('COM-19', 'CAB-MF', 'Lot de dix fils mâle-femelle', 'connectique', 35, 0, 'Tiroir D03'),
('COM-20', 'CAB-FF', 'Lot de dix fils femelle-femelle', 'connectique', 27, 0, 'Tiroir D04'),
('COM-21', 'CAB-USB-C', 'Câble USB-C données', 'connectique', 31, 0, 'Tiroir D05'),
('COM-22', 'LED-R', 'LED rouge', 'signalisation', 110, 0, 'Tiroir E01'),
('COM-23', 'LED-V', 'LED verte', 'signalisation', 96, 0, 'Tiroir E02'),
('COM-24', 'LED-B', 'LED bleue', 'signalisation', 74, 0, 'Tiroir E03'),
('COM-25', 'AFF-01', 'Petit écran OLED I2C', 'affichage', 14, 0, 'Tiroir E04'),
('COM-26', 'AFF-02', 'Afficheur quatre chiffres', 'affichage', 17, 0, 'Tiroir E05'),
('COM-27', 'BTN-01', 'Bouton poussoir', 'commande', 72, 0, 'Tiroir F01'),
('COM-28', 'POT-10K', 'Potentiomètre 10 kiloohms', 'commande', 48, 0, 'Tiroir F02'),
('COM-29', 'MOT-01', 'Microservomoteur', 'actionneurs', 21, 0, 'Tiroir F03'),
('COM-30', 'BUZ-01', 'Buzzer 5 V', 'signalisation', 26, 0, 'Tiroir E06');

-- --------------------------------------------------------

--
-- Table structure for table `documents_commande`
--

DROP TABLE IF EXISTS `documents_commande`;
CREATE TABLE IF NOT EXISTS `documents_commande` (
  `id_document` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `nom_fichier` varchar(255) NOT NULL,
  `chemin_fichier` varchar(500) NOT NULL,
  `type_document` varchar(50) NOT NULL DEFAULT 'BON_COMMANDE',
  `date_generation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_document`),
  KEY `fk_document_commande` (`id_commande`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `groupes`
--

DROP TABLE IF EXISTS `groupes`;
CREATE TABLE IF NOT EXISTS `groupes` (
  `id_groupe` int(11) NOT NULL AUTO_INCREMENT,
  `nom_groupe` varchar(100) NOT NULL,
  PRIMARY KEY (`id_groupe`),
  UNIQUE KEY `nom_groupe` (`nom_groupe`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `groupes`
--

INSERT INTO `groupes` (`id_groupe`, `nom_groupe`) VALUES
(1, 'Groupe 01');

-- --------------------------------------------------------

--
-- Table structure for table `historique_commandes`
--

DROP TABLE IF EXISTS `historique_commandes`;
CREATE TABLE IF NOT EXISTS `historique_commandes` (
  `id_historique` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `id_utilisateur` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `date_action` datetime NOT NULL DEFAULT current_timestamp(),
  `commentaire` text DEFAULT NULL,
  PRIMARY KEY (`id_historique`),
  KEY `fk_historique_commande` (`id_commande`),
  KEY `fk_historique_utilisateur` (`id_utilisateur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lignes_commande`
--

DROP TABLE IF EXISTS `lignes_commande`;
CREATE TABLE IF NOT EXISTS `lignes_commande` (
  `id_ligne` int(11) NOT NULL AUTO_INCREMENT,
  `id_version` int(11) NOT NULL,
  `id_composant` varchar(10) NOT NULL,
  `reference_composant` varchar(50) NOT NULL,
  `libelle_composant` varchar(255) NOT NULL,
  `quantite` int(10) UNSIGNED NOT NULL,
  `type_demande` enum('STANDARD','REMPLACEMENT') NOT NULL DEFAULT 'STANDARD',
  `id_ligne_remplacee` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_ligne`),
  KEY `fk_ligne_version` (`id_version`),
  KEY `fk_ligne_composant` (`id_composant`),
  KEY `fk_ligne_remplacee` (`id_ligne_remplacee`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

DROP TABLE IF EXISTS `reservations`;
CREATE TABLE IF NOT EXISTS `reservations` (
  `id_reservation` int(11) NOT NULL AUTO_INCREMENT,
  `id_ligne` int(11) NOT NULL,
  `quantite` int(10) UNSIGNED NOT NULL,
  `date_reservation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_liberation` datetime DEFAULT NULL,
  PRIMARY KEY (`id_reservation`),
  KEY `fk_reservation_ligne` (`id_ligne`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `statuts`
--

DROP TABLE IF EXISTS `statuts`;
CREATE TABLE IF NOT EXISTS `statuts` (
  `id_statut` int(11) NOT NULL AUTO_INCREMENT,
  `etat` varchar(40) NOT NULL,
  PRIMARY KEY (`id_statut`),
  UNIQUE KEY `etat` (`etat`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `statuts`
--

INSERT INTO `statuts` (`id_statut`, `etat`) VALUES
(3, 'ACCEPTEE'),
(2, 'EN_ATTENTE_CLIENT'),
(1, 'EN_ATTENTE_MAGASINIER'),
(5, 'RECEPTIONNEE'),
(4, 'REFUSEE');

-- --------------------------------------------------------

--
-- Table structure for table `utilisateurs`
--

DROP TABLE IF EXISTS `utilisateurs`;
CREATE TABLE IF NOT EXISTS `utilisateurs` (
  `id_utilisateur` int(11) NOT NULL AUTO_INCREMENT,
  `id_groupe` int(11) DEFAULT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `role` enum('CLIENT','MAGASINIER') NOT NULL,
  PRIMARY KEY (`id_utilisateur`),
  UNIQUE KEY `email` (`email`),
  KEY `fk_utilisateur_groupe` (`id_groupe`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id_utilisateur`, `id_groupe`, `nom`, `prenom`, `email`, `mot_de_passe`, `role`) VALUES
(1, 1, 'Test', 'Client', 'client@test.local', '$2y$12$NwW9dVMm9uAhrTe9RojxQeHRN9viLJxdVA/S1xBKBul4K0R.FdsWW', 'CLIENT'),
(3, NULL, 'Test', 'Magasinier', 'magasinier@test.local', '$2y$12$73M8riQE/lURQFCKt1Ifu.oJC7BoIBIwdveffoCAtiIDZ5D5G9P7.', 'MAGASINIER');

-- --------------------------------------------------------

--
-- Table structure for table `versions_commande`
--

DROP TABLE IF EXISTS `versions_commande`;
CREATE TABLE IF NOT EXISTS `versions_commande` (
  `id_version` int(11) NOT NULL AUTO_INCREMENT,
  `id_commande` int(11) NOT NULL,
  `numero_version` int(10) UNSIGNED NOT NULL,
  `id_auteur` int(11) NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_version`),
  UNIQUE KEY `uq_numero_version` (`id_commande`,`numero_version`),
  KEY `fk_version_auteur` (`id_auteur`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `commandes`
--
ALTER TABLE `commandes`
  ADD CONSTRAINT `fk_commande_createur` FOREIGN KEY (`id_utilisateur_createur`) REFERENCES `utilisateurs` (`id_utilisateur`),
  ADD CONSTRAINT `fk_commande_groupe` FOREIGN KEY (`id_groupe`) REFERENCES `groupes` (`id_groupe`),
  ADD CONSTRAINT `fk_commande_statut` FOREIGN KEY (`id_statut`) REFERENCES `statuts` (`id_statut`);

--
-- Constraints for table `documents_commande`
--
ALTER TABLE `documents_commande`
  ADD CONSTRAINT `fk_document_commande` FOREIGN KEY (`id_commande`) REFERENCES `commandes` (`id_commande`) ON DELETE CASCADE;

--
-- Constraints for table `historique_commandes`
--
ALTER TABLE `historique_commandes`
  ADD CONSTRAINT `fk_historique_commande` FOREIGN KEY (`id_commande`) REFERENCES `commandes` (`id_commande`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_historique_utilisateur` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE SET NULL;

--
-- Constraints for table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD CONSTRAINT `fk_utilisateur_groupe` FOREIGN KEY (`id_groupe`) REFERENCES `groupes` (`id_groupe`) ON DELETE SET NULL;

--
-- Constraints for table `versions_commande`
--
ALTER TABLE `versions_commande`
  ADD CONSTRAINT `fk_version_auteur` FOREIGN KEY (`id_auteur`) REFERENCES `utilisateurs` (`id_utilisateur`),
  ADD CONSTRAINT `fk_version_commande` FOREIGN KEY (`id_commande`) REFERENCES `commandes` (`id_commande`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
