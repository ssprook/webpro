CREATE DATABASE IF NOT EXISTS partagedecours;
USE partagedecours;

-- Table des utilisateurs
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    login VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Administrateur', 'Etudiant') NOT NULL DEFAULT 'Etudiant',
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des documents
CREATE TABLE documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(255) NOT NULL,
    nom_fichier VARCHAR(255) NOT NULL,
    date_ajout TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    utilisateur_id INT,
    FOREIGN KEY (utilisateur_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insertion du compte administrateur obligatoire
-- Mot de passe: ENSIASD2026 (hashé avec PASSWORD_DEFAULT)
INSERT INTO users (login, password, role) VALUES 
('ENSIASD', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur');

-- Insertion de documents de test (jeu d'essai)
INSERT INTO documents (titre, nom_fichier, utilisateur_id) VALUES 
('Cours de Programmation Web', 'cours_programmation_web.pdf', 1),
('Introduction aux Bases de Données', 'intro_bdd.pdf', 1),
('Algorithmes et Structures de Données', 'algorithmes_structures.pdf', 1),
('Développement Mobile', 'dev_mobile.pdf', 1),
('Sécurité Informatique', 'securite_info.pdf', 1);
