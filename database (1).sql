-- ============================================
-- MAISON ÉLITE - Base de données E-Commerce
-- ============================================

CREATE DATABASE IF NOT EXISTS maison_elite CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE maison_elite;

-- Table des catégories
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT,
    nom VARCHAR(200) NOT NULL,
    slug VARCHAR(200) NOT NULL UNIQUE,
    description TEXT,
    prix DECIMAL(10,2) NOT NULL,
    prix_promo DECIMAL(10,2) DEFAULT NULL,
    stock INT DEFAULT 0,
    image_principale VARCHAR(255),
    images JSON,
    tailles JSON,
    couleurs JSON,
    featured BOOLEAN DEFAULT FALSE,
    actif BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- Table des utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prenom VARCHAR(100) NOT NULL,
    nom VARCHAR(100) NOT NULL,
    email VARCHAR(200) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    adresse TEXT,
    ville VARCHAR(100),
    code_postal VARCHAR(10),
    pays VARCHAR(100) DEFAULT 'France',
    role ENUM('client','admin') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des commandes
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT,
    numero VARCHAR(20) NOT NULL UNIQUE,
    statut ENUM('en_attente','confirme','expedie','livre','annule') DEFAULT 'en_attente',
    total DECIMAL(10,2) NOT NULL,
    adresse_livraison TEXT,
    methode_paiement VARCHAR(50),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

-- Table des items de commande
CREATE TABLE commande_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT,
    produit_id INT,
    nom_produit VARCHAR(200),
    taille VARCHAR(10),
    couleur VARCHAR(50),
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- Table du panier (sessions)
CREATE TABLE panier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    produit_id INT,
    taille VARCHAR(10),
    couleur VARCHAR(50),
    quantite INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- Table des avis
CREATE TABLE avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    produit_id INT,
    utilisateur_id INT,
    note INT CHECK (note >= 1 AND note <= 5),
    commentaire TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (produit_id) REFERENCES produits(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
);

-- ============================================
-- DONNÉES DE DÉMONSTRATION
-- ============================================

INSERT INTO categories (nom, slug, description, image) VALUES
('Femme', 'femme', 'Collection femme haute couture', 'cat_femme.jpg'),
('Homme', 'homme', 'Collection homme sur mesure', 'cat_homme.jpg'),
('Accessoires', 'accessoires', 'Accessoires de luxe', 'cat_accessoires.jpg'),
('Nouveautés', 'nouveautes', 'Dernières collections', 'cat_new.jpg');

INSERT INTO produits (categorie_id, nom, slug, description, prix, stock, tailles, couleurs, featured, actif) VALUES
(1, 'Robe Soirée Élégante', 'robe-soiree-elegante', 'Robe longue en soie naturelle, coupe asymétrique parfaite pour les grandes occasions.', 890.00, 15, '["XS","S","M","L","XL"]', '["Noir","Bordeaux","Champagne"]', TRUE, TRUE),
(1, 'Blazer Structuré Femme', 'blazer-structure-femme', 'Blazer en laine mérinos double face, coupe ajustée et épaules marquées.', 650.00, 20, '["XS","S","M","L"]', '["Camel","Noir","Blanc cassé"]', TRUE, TRUE),
(1, 'Pantalon Palazzo', 'pantalon-palazzo', 'Pantalon large en crêpe de soie, tombé impeccable et confort absolu.', 380.00, 25, '["XS","S","M","L","XL"]', '["Noir","Beige","Marine"]', FALSE, TRUE),
(2, 'Costume Trois Pièces', 'costume-trois-pieces', 'Costume tailleur sur mesure en laine fine italienne, coupe cintrée moderne.', 1290.00, 10, '["46","48","50","52","54"]', '["Anthracite","Marine","Gris perle"]', TRUE, TRUE),
(2, 'Chemise Oxford Premium', 'chemise-oxford-premium', 'Chemise en coton égyptien à armure Oxford, col français, poignets mousquetaires.', 220.00, 30, '["S","M","L","XL","XXL"]', '["Blanc","Bleu ciel","Ecru"]', FALSE, TRUE),
(2, 'Manteau Cachemire', 'manteau-cachemire', 'Manteau en pur cachemire mongol, coupe droite élégante, boutons en corne.', 1850.00, 8, '["S","M","L","XL"]', '["Camel","Gris","Noir"]', TRUE, TRUE),
(3, 'Sac Cuir Pleine Fleur', 'sac-cuir-pleine-fleur', 'Sac à main en cuir pleine fleur tannage végétal, coutures sellier.', 750.00, 12, '["Unique"]', '["Cognac","Noir","Bordeaux"]', TRUE, TRUE),
(3, 'Ceinture Crocodile', 'ceinture-crocodile', 'Ceinture en cuir de veau grainé façon crocodile, boucle en laiton doré.', 290.00, 20, '["S","M","L","XL"]', '["Noir","Marron","Cognac"]', FALSE, TRUE);

-- Admin par défaut (password: admin123)
INSERT INTO utilisateurs (prenom, nom, email, password, role) VALUES
('Admin', 'Maison', 'admin@maisonelite.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
