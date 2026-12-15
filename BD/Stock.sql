CREATE DATABASE IF NOT EXISTS gestion_stock
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE gestion_stock;

CREATE TABLE IF NOT EXISTS composants (
    id_composant VARCHAR(10) PRIMARY KEY,
    reference VARCHAR(50) NOT NULL UNIQUE,
    libelle VARCHAR(255) NOT NULL,
    famille VARCHAR(50) NOT NULL,
    unites_en_reserve INT UNSIGNED NOT NULL DEFAULT 0,
    quantite_reservee INT UNSIGNED NOT NULL DEFAULT 0,
    emplacement VARCHAR(100) NOT NULL
);

INSERT INTO composants
(id_composant, reference, libelle, famille,
 unites_en_reserve, quantite_reservee, emplacement)
VALUES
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
