# MAISON ÉLITE — Site E-Commerce
## Structure du projet

```
ecommerce_vetements/
├── index.html          ← Page principale (Frontend)
├── config.php          ← Configuration & connexion MySQL
├── api.php             ← API REST (toutes les requêtes AJAX)
├── database.sql        ← Schéma + données de démonstration
└── README.md           ← Ce fichier
```

## Installation

### 1. Base de données MySQL (externe)

Importez `database.sql` sur votre serveur MySQL externe :
```bash
mysql -h votre-host -u user -p < database.sql
```

Ou via phpMyAdmin : Importer → Choisir le fichier → database.sql

### 2. Configuration

Modifiez `config.php` :
```php
define('DB_HOST', 'votre-host-mysql.com');   // Hôte MySQL externe
define('DB_PORT', '3306');                    // Port (3306 par défaut)
define('DB_NAME', 'maison_elite');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');
define('SITE_URL', 'https://votre-domaine.com');
```

### 3. Déploiement

Uploadez tous les fichiers sur votre serveur web (Apache/Nginx avec PHP 7.4+).
Assurez-vous que PHP a accès à PDO et PDO_MySQL.

## Mode démonstration

Sans PHP/MySQL, le site fonctionne **entièrement en mode démo** avec :
- 8 produits de démonstration
- Panier fonctionnel (localStorage-like en mémoire)
- Auth simulée (demo@maisonelite.com / demo123)
- Toutes les interactions UI opérationnelles

Pour activer le mode PHP réel, dans `index.html` changez :
```javascript
let isDemo = true;  →  let isDemo = false;
```

## Fonctionnalités

### Frontend
- Design luxe avec typographie Cormorant Garamond + Jost
- Curseur personnalisé doré
- Loader animé
- Hero plein écran avec animations
- Grille de catégories interactive
- Catalogue produits avec filtres
- Panier coulissant en temps réel
- Modal produit avec sélection taille/couleur
- Tunnel de commande
- Recherche overlay
- Newsletter
- Design responsive (mobile/tablette/desktop)

### Backend PHP + MySQL
- API REST complète (`api.php`)
- Authentification avec sessions PHP
- Gestion panier (base de données)
- Système de commandes
- Connexion MySQL PDO sécurisée
- Requêtes préparées (protection injection SQL)

## Identifiants Admin
- Email : admin@maisonelite.com
- Mot de passe : admin123

## Technologies
- HTML5 / CSS3 (variables CSS, Grid, Flexbox, animations)
- JavaScript ES6+ (Fetch API, async/await)
- PHP 7.4+ (PDO, sessions, password_hash)
- MySQL 5.7+ / MariaDB 10.3+
