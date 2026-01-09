-- =====================================================
-- BASE DE DONNÉES COMPLÈTE - MA BANQUE PROFESSIONNELLE
-- Date de création: 08/01/2026
-- Version: 2.0 - Édition Professionnelle
-- =====================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS mabanque CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mabanque;

-- =====================================================
-- TABLE: utilisateurs
-- Description: Gestion des clients et administrateurs
-- =====================================================

CREATE TABLE IF NOT EXISTS utilisateurs (
  id_utilisateurs INT(11) NOT NULL AUTO_INCREMENT,
  nom VARCHAR(50) NOT NULL,
  prenom VARCHAR(50) NOT NULL,
  email VARCHAR(255) NOT NULL,
  tel VARCHAR(20) NOT NULL,
  mot_de_passe VARCHAR(255) NOT NULL,
  role ENUM('Client', 'Gestionnaire', 'Admin') NOT NULL DEFAULT 'Client',
  sexe ENUM('M', 'F', 'Autre') DEFAULT NULL,
  date_naissance DATE DEFAULT NULL,
  adresse TEXT DEFAULT NULL,
  ville VARCHAR(100) DEFAULT NULL,
  code_postal VARCHAR(10) DEFAULT NULL,
  pays VARCHAR(50) DEFAULT 'France',
  photo_profil VARCHAR(255) DEFAULT NULL,
  statut ENUM('actif', 'inactif', 'suspendu') DEFAULT 'actif',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  derniere_connexion DATETIME DEFAULT NULL,
  PRIMARY KEY (id_utilisateurs),
  UNIQUE KEY email (email),
  KEY idx_statut (statut),
  KEY idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: comptes
-- Description: Comptes bancaires des utilisateurs
-- =====================================================

CREATE TABLE IF NOT EXISTS comptes (
  id_compte INT(11) NOT NULL AUTO_INCREMENT,
  num_compte VARCHAR(34) NOT NULL,
  type_compte ENUM('Courant', 'Epargne', 'Jeune', 'Pro') NOT NULL DEFAULT 'Courant',
  solde DECIMAL(15,2) NOT NULL DEFAULT 0.00,
  devise VARCHAR(3) DEFAULT 'EUR',
  statut ENUM('actif', 'bloque', 'ferme') DEFAULT 'actif',
  plafond_debit DECIMAL(15,2) DEFAULT 1000.00,
  plafond_credit DECIMAL(15,2) DEFAULT 5000.00,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  date_modification DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_compte),
  UNIQUE KEY num_compte (num_compte),
  KEY idx_statut (statut),
  KEY idx_type (type_compte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: user_comptes
-- Description: Liaison utilisateurs-comptes (N:N)
-- =====================================================

CREATE TABLE IF NOT EXISTS user_comptes (
  id INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  compte_id INT(11) NOT NULL,
  role_compte ENUM('titulaire', 'cotitulaire', 'mandataire') DEFAULT 'titulaire',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY unique_user_compte (user_id, compte_id),
  KEY fk_user (user_id),
  KEY fk_compte (compte_id),
  CONSTRAINT fk_user_comptes_user FOREIGN KEY (user_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
  CONSTRAINT fk_user_comptes_compte FOREIGN KEY (compte_id) REFERENCES comptes (id_compte) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: transactions
-- Description: Historique complet des transactions
-- =====================================================

CREATE TABLE IF NOT EXISTS transactions (
  id_transaction INT(11) NOT NULL AUTO_INCREMENT,
  code_compte INT(11) NOT NULL,
  id_compte_dest INT(11) DEFAULT NULL,
  type_transaction ENUM('depot', 'retrait', 'virement', 'prelevement', 'paiement_cb', 'cheque') NOT NULL,
  montant DECIMAL(15,2) NOT NULL,
  devise VARCHAR(3) DEFAULT 'EUR',
  libelle VARCHAR(255) NOT NULL,
  reference VARCHAR(50) DEFAULT NULL,
  statut ENUM('en_attente', 'validee', 'rejetee', 'annulee') DEFAULT 'validee',
  solde_avant DECIMAL(15,2) DEFAULT NULL,
  solde_apres DECIMAL(15,2) DEFAULT NULL,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  date_valeur DATE DEFAULT NULL,
  motif_rejet TEXT DEFAULT NULL,
  PRIMARY KEY (id_transaction),
  KEY idx_compte_source (code_compte),
  KEY idx_compte_dest (id_compte_dest),
  KEY idx_date (date_creation),
  KEY idx_statut (statut),
  KEY idx_type (type_transaction),
  CONSTRAINT fk_transactions_source FOREIGN KEY (code_compte) REFERENCES comptes (id_compte),
  CONSTRAINT fk_transactions_dest FOREIGN KEY (id_compte_dest) REFERENCES comptes (id_compte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: beneficiaires
-- Description: Bénéficiaires enregistrés pour virements
-- =====================================================

CREATE TABLE IF NOT EXISTS beneficiaires (
  id_beneficiaire INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  nom_beneficiaire VARCHAR(100) NOT NULL,
  prenom_beneficiaire VARCHAR(100) DEFAULT NULL,
  iban VARCHAR(34) NOT NULL,
  bic VARCHAR(11) DEFAULT NULL,
  banque VARCHAR(100) DEFAULT NULL,
  statut ENUM('actif', 'inactif') DEFAULT 'actif',
  date_ajout DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_beneficiaire),
  KEY fk_benef_user (user_id),
  CONSTRAINT fk_beneficiaires_user FOREIGN KEY (user_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: cartes_bancaires
-- Description: Cartes bancaires liées aux comptes
-- =====================================================

CREATE TABLE IF NOT EXISTS cartes_bancaires (
  id_carte INT(11) NOT NULL AUTO_INCREMENT,
  compte_id INT(11) NOT NULL,
  numero_carte VARCHAR(16) NOT NULL,
  type_carte ENUM('Visa', 'Mastercard', 'Maestro') DEFAULT 'Visa',
  niveau_carte ENUM('Classic', 'Gold', 'Platinum') DEFAULT 'Classic',
  date_expiration DATE NOT NULL,
  cryptogramme VARCHAR(3) NOT NULL,
  plafond_paiement DECIMAL(10,2) DEFAULT 3000.00,
  plafond_retrait DECIMAL(10,2) DEFAULT 1000.00,
  statut ENUM('active', 'bloquee', 'expiree') DEFAULT 'active',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_carte),
  UNIQUE KEY numero_carte (numero_carte),
  KEY fk_carte_compte (compte_id),
  CONSTRAINT fk_cartes_compte FOREIGN KEY (compte_id) REFERENCES comptes (id_compte) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: prets
-- Description: Gestion des prêts et crédits
-- =====================================================

CREATE TABLE IF NOT EXISTS prets (
  id_pret INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  compte_id INT(11) NOT NULL,
  type_pret ENUM('personnel', 'immobilier', 'auto', 'consommation') NOT NULL,
  montant_initial DECIMAL(15,2) NOT NULL,
  montant_restant DECIMAL(15,2) NOT NULL,
  taux_interet DECIMAL(5,2) NOT NULL,
  duree_mois INT(11) NOT NULL,
  mensualite DECIMAL(10,2) NOT NULL,
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  statut ENUM('en_cours', 'termine', 'suspendu') DEFAULT 'en_cours',
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pret),
  KEY fk_pret_user (user_id),
  KEY fk_pret_compte (compte_id),
  CONSTRAINT fk_prets_user FOREIGN KEY (user_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE,
  CONSTRAINT fk_prets_compte FOREIGN KEY (compte_id) REFERENCES comptes (id_compte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: logs
-- Description: Journal d'activité et audit
-- =====================================================

CREATE TABLE IF NOT EXISTS logs (
  id_log INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) DEFAULT NULL,
  action VARCHAR(100) NOT NULL,
  details TEXT DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent TEXT DEFAULT NULL,
  date_action DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_log),
  KEY idx_user (user_id),
  KEY idx_date (date_action),
  KEY idx_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- TABLE: notifications
-- Description: Système de notifications utilisateurs
-- =====================================================

CREATE TABLE IF NOT EXISTS notifications (
  id_notification INT(11) NOT NULL AUTO_INCREMENT,
  user_id INT(11) NOT NULL,
  titre VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  type_notification ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
  lue TINYINT(1) DEFAULT 0,
  date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notification),
  KEY fk_notif_user (user_id),
  KEY idx_lue (lue),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES utilisateurs (id_utilisateurs) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- DONNÉES DE DÉMONSTRATION
-- =====================================================

-- Insertion d'utilisateurs de test
INSERT INTO utilisateurs (nom, prenom, email, tel, mot_de_passe, role, sexe, date_naissance, adresse, ville, code_postal, statut) VALUES
('Martin', 'Jean', 'jean.martin@email.com', '0601020304', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client', 'M', '1985-05-15', '123 Rue de la Paix', 'Paris', '75001', 'actif'),
('Dubois', 'Sophie', 'sophie.dubois@email.com', '0602030405', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client', 'F', '1990-08-22', '456 Avenue des Champs', 'Lyon', '69001', 'actif'),
('Bernard', 'Pierre', 'pierre.bernard@email.com', '0603040506', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Client', 'M', '1978-03-10', '789 Boulevard Victor Hugo', 'Marseille', '13001', 'actif'),
('Admin', 'Banque', 'admin@mabanque.fr', '0600000000', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'M', '1980-01-01', '1 Place de la Banque', 'Paris', '75008', 'actif');

-- Insertion de comptes bancaires
INSERT INTO comptes (num_compte, type_compte, solde, devise, statut, plafond_debit, plafond_credit) VALUES
('FR76 3000 1001 0123456789 01', 'Courant', 2500.50, 'EUR', 'actif', 1000.00, 5000.00),
('FR76 3000 1002 0987654321 02', 'Epargne', 15000.00, 'EUR', 'actif', 500.00, 10000.00),
('FR76 3000 1003 1122334455 03', 'Courant', 1800.75, 'EUR', 'actif', 1000.00, 5000.00),
('FR76 3000 1004 5566778899 04', 'Pro', 25000.00, 'EUR', 'actif', 5000.00, 20000.00),
('FR76 3000 1005 9988776655 05', 'Jeune', 450.30, 'EUR', 'actif', 500.00, 1000.00);

-- Liaison utilisateurs-comptes
INSERT INTO user_comptes (user_id, compte_id, role_compte) VALUES
(1, 1, 'titulaire'),
(1, 2, 'titulaire'),
(2, 3, 'titulaire'),
(3, 4, 'titulaire'),
(1, 5, 'titulaire');

-- Insertion de transactions de démonstration
INSERT INTO transactions (code_compte, id_compte_dest, type_transaction, montant, libelle, reference, statut, solde_avant, solde_apres, date_valeur) VALUES
(1, NULL, 'depot', 1000.00, 'Dépôt en espèces', 'DEP001', 'validee', 1500.50, 2500.50, CURRENT_DATE),
(1, 3, 'virement', 200.00, 'Virement à Sophie Dubois', 'VIR001', 'validee', 2500.50, 2300.50, CURRENT_DATE),
(3, NULL, 'retrait', 150.00, 'Retrait GAB', 'RET001', 'validee', 1950.75, 1800.75, CURRENT_DATE),
(2, NULL, 'depot', 5000.00, 'Versement épargne', 'DEP002', 'validee', 10000.00, 15000.00, DATE_SUB(CURRENT_DATE, INTERVAL 5 DAY)),
(4, NULL, 'paiement_cb', 350.50, 'Achat fournitures bureau', 'CB001', 'validee', 25350.50, 25000.00, DATE_SUB(CURRENT_DATE, INTERVAL 2 DAY));

-- Insertion de bénéficiaires
INSERT INTO beneficiaires (user_id, nom_beneficiaire, prenom_beneficiaire, iban, bic, banque, statut) VALUES
(1, 'Dubois', 'Sophie', 'FR76 3000 1003 1122334455 03', 'BNPAFRPP', 'BNP Paribas', 'actif'),
(1, 'Martin', 'Marie', 'FR76 1234 5678 9012 3456 78 90', 'CEPAFRPP', 'Crédit Agricole', 'actif'),
(2, 'Martin', 'Jean', 'FR76 3000 1001 0123456789 01', 'BNPAFRPP', 'BNP Paribas', 'actif');

-- Insertion de cartes bancaires
INSERT INTO cartes_bancaires (compte_id, numero_carte, type_carte, niveau_carte, date_expiration, cryptogramme, plafond_paiement, plafond_retrait, statut) VALUES
(1, '4532123456789012', 'Visa', 'Classic', '2028-12-31', '123', 3000.00, 1000.00, 'active'),
(3, '5412345678901234', 'Mastercard', 'Gold', '2027-06-30', '456', 5000.00, 1500.00, 'active'),
(4, '4532987654321098', 'Visa', 'Platinum', '2029-03-31', '789', 10000.00, 3000.00, 'active');

-- Insertion de prêts
INSERT INTO prets (user_id, compte_id, type_pret, montant_initial, montant_restant, taux_interet, duree_mois, mensualite, date_debut, date_fin, statut) VALUES
(1, 1, 'personnel', 10000.00, 8500.00, 3.50, 60, 180.00, '2024-01-01', '2029-01-01', 'en_cours'),
(3, 4, 'immobilier', 200000.00, 185000.00, 1.80, 240, 950.00, '2023-06-01', '2043-06-01', 'en_cours');

-- Insertion de notifications
INSERT INTO notifications (user_id, titre, message, type_notification, lue) VALUES
(1, 'Bienvenue !', 'Bienvenue sur votre espace bancaire en ligne Ma Banque.', 'success', 0),
(1, 'Virement effectué', 'Votre virement de 200.00 EUR a été effectué avec succès.', 'success', 0),
(2, 'Nouveau message', 'Vous avez reçu un virement de 200.00 EUR.', 'info', 0);

-- =====================================================
-- INDEX ET OPTIMISATIONS
-- =====================================================

-- Index de performance additionnels
ALTER TABLE transactions ADD INDEX idx_compound_compte_date (code_compte, date_creation);
ALTER TABLE transactions ADD INDEX idx_compound_type_statut (type_transaction, statut);

COMMIT;

-- Message de fin
SELECT 'Base de données Ma Banque créée avec succès !' as Message;
SELECT COUNT(*) as 'Nombre d utilisateurs' FROM utilisateurs;
SELECT COUNT(*) as 'Nombre de comptes' FROM comptes;
SELECT COUNT(*) as 'Nombre de transactions' FROM transactions;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
