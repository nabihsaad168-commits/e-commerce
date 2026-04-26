<?php
// ============================================
// CONFIGURATION - MAISON ÉLITE
// ============================================

// Configuration base de données MySQL EXTERNE
define('DB_HOST', 'votre-host-mysql.com');   // Ex: db.example.com ou IP
define('DB_PORT', '3306');
define('DB_NAME', 'maison_elite');
define('DB_USER', 'votre_utilisateur');
define('DB_PASS', 'votre_mot_de_passe');

// Configuration site
define('SITE_NAME', 'MAISON ÉLITE');
define('SITE_URL', 'http://localhost/ecommerce_vetements');
define('CURRENCY', '€');

// Sessions
define('SESSION_LIFETIME', 3600 * 24 * 7); // 7 jours

// ============================================
// CONNEXION PDO
// ============================================
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false, // Pour MySQL externe
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Connexion échouée: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// Démarrage de session
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.gc_maxlifetime', SESSION_LIFETIME);
    session_start();
}

// ============================================
// FONCTIONS UTILITAIRES
// ============================================

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function formatPrice($price) {
    return number_format($price, 2, ',', ' ') . ' ' . CURRENCY;
}

function generateOrderNumber() {
    return 'ME-' . date('Y') . '-' . strtoupper(substr(uniqid(), -6));
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function getCartCount() {
    $db = getDB();
    $sid = session_id();
    $stmt = $db->prepare("SELECT SUM(quantite) FROM panier WHERE session_id = ?");
    $stmt->execute([$sid]);
    return (int)$stmt->fetchColumn();
}

function getCartItems() {
    $db = getDB();
    $sid = session_id();
    $stmt = $db->prepare("
        SELECT p.id, p.session_id, p.quantite, p.taille, p.couleur,
               pr.nom, pr.prix, pr.prix_promo, pr.image_principale, pr.slug
        FROM panier p
        JOIN produits pr ON p.produit_id = pr.id
        WHERE p.session_id = ?
    ");
    $stmt->execute([$sid]);
    return $stmt->fetchAll();
}

function getCartTotal() {
    $items = getCartItems();
    $total = 0;
    foreach ($items as $item) {
        $prix = $item['prix_promo'] ?? $item['prix'];
        $total += $prix * $item['quantite'];
    }
    return $total;
}
?>
