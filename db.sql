-- Base de données: kine
CREATE DATABASE IF NOT EXISTS kine CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE kine;

-- Utilisateurs
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('docteur','assistant','secretaire') DEFAULT 'docteur',
  full_name VARCHAR(100) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Patients
CREATE TABLE IF NOT EXISTS patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  birthdate DATE DEFAULT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  cnas VARCHAR(50) DEFAULT NULL,
  address VARCHAR(150) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Factures
CREATE TABLE IF NOT EXISTS invoices (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  tva_option ENUM('0','9','19','9+19') DEFAULT '19',
  tva9 DECIMAL(10,2) AS (CASE WHEN tva_option IN ('9','9+19') THEN ROUND(amount*0.09,2) ELSE 0 END) STORED,
  tva19 DECIMAL(10,2) AS (CASE WHEN tva_option IN ('19','9+19') THEN ROUND(amount*0.19,2) ELSE 0 END) STORED,
  total DECIMAL(10,2) AS (
    ROUND(amount 
      + (CASE WHEN tva_option IN ('9','9+19') THEN amount*0.09 ELSE 0 END) 
      + (CASE WHEN tva_option IN ('19','9+19') THEN amount*0.19 ELSE 0 END),2)
  ) STORED,
  note VARCHAR(255) DEFAULT NULL,
  date_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Certificats médicaux (sans TVA)
CREATE TABLE IF NOT EXISTS medical_certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  content MEDIUMTEXT NOT NULL,
  date_created TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Rapports sauvegardés
CREATE TABLE IF NOT EXISTS reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  type VARCHAR(50) NOT NULL,
  title VARCHAR(150) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Admin par défaut (username: docteur, password: 123456)
INSERT INTO users (username, password, role, full_name)
VALUES (
  'docteur',
  '123456',
  'docteur',
  'Docteur Principal'
)
ON DUPLICATE KEY UPDATE username=username;
