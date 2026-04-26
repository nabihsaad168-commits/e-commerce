<?php
// ============================================
// API.PHP - Gestionnaire AJAX
// MAISON ÉLITE
// ============================================

require_once 'config.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

switch ($action) {

    // ---- PRODUITS ----
    case 'get_products':
        $db = getDB();
        $categorie = $_GET['categorie'] ?? null;
        $search = $_GET['search'] ?? null;
        $featured = $_GET['featured'] ?? null;
        $limit = (int)($_GET['limit'] ?? 8);
        $offset = (int)($_GET['offset'] ?? 0);

        $where = ["pr.actif = 1"];
        $params = [];

        if ($categorie) {
            $where[] = "c.slug = ?";
            $params[] = $categorie;
        }
        if ($search) {
            $where[] = "(pr.nom LIKE ? OR pr.description LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if ($featured) {
            $where[] = "pr.featured = 1";
        }

        $whereClause = implode(' AND ', $where);
        $stmt = $db->prepare("
            SELECT pr.*, c.nom as categorie_nom, c.slug as categorie_slug
            FROM produits pr
            LEFT JOIN categories c ON pr.categorie_id = c.id
            WHERE $whereClause
            ORDER BY pr.created_at DESC
            LIMIT ? OFFSET ?
        ");
        $params[] = $limit;
        $params[] = $offset;
        $stmt->execute($params);
        $products = $stmt->fetchAll();

        // Count total
        $stmtCount = $db->prepare("
            SELECT COUNT(*) FROM produits pr
            LEFT JOIN categories c ON pr.categorie_id = c.id
            WHERE $whereClause
        ");
        array_pop($params); array_pop($params);
        $stmtCount->execute($params);
        $total = $stmtCount->fetchColumn();

        foreach ($products as &$p) {
            $p['tailles'] = json_decode($p['tailles'], true);
            $p['couleurs'] = json_decode($p['couleurs'], true);
            $p['prix_formate'] = formatPrice($p['prix']);
            if ($p['prix_promo']) $p['prix_promo_formate'] = formatPrice($p['prix_promo']);
        }

        echo json_encode(['success' => true, 'data' => $products, 'total' => $total]);
        break;

    case 'get_product':
        $db = getDB();
        $slug = $_GET['slug'] ?? '';
        $stmt = $db->prepare("
            SELECT pr.*, c.nom as categorie_nom, c.slug as categorie_slug
            FROM produits pr
            LEFT JOIN categories c ON pr.categorie_id = c.id
            WHERE pr.slug = ? AND pr.actif = 1
        ");
        $stmt->execute([$slug]);
        $product = $stmt->fetch();

        if ($product) {
            $product['tailles'] = json_decode($product['tailles'], true);
            $product['couleurs'] = json_decode($product['couleurs'], true);
            $product['prix_formate'] = formatPrice($product['prix']);
            if ($product['prix_promo']) $product['prix_promo_formate'] = formatPrice($product['prix_promo']);

            // Avis
            $stmtAvis = $db->prepare("
                SELECT a.*, u.prenom, u.nom FROM avis a
                JOIN utilisateurs u ON a.utilisateur_id = u.id
                WHERE a.produit_id = ? ORDER BY a.created_at DESC
            ");
            $stmtAvis->execute([$product['id']]);
            $product['avis'] = $stmtAvis->fetchAll();

            // Note moyenne
            $stmtNote = $db->prepare("SELECT AVG(note) FROM avis WHERE produit_id = ?");
            $stmtNote->execute([$product['id']]);
            $product['note_moyenne'] = round($stmtNote->fetchColumn(), 1);

            echo json_encode(['success' => true, 'data' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Produit non trouvé']);
        }
        break;

    // ---- CATEGORIES ----
    case 'get_categories':
        $db = getDB();
        $stmt = $db->query("SELECT * FROM categories ORDER BY nom");
        echo json_encode(['success' => true, 'data' => $stmt->fetchAll()]);
        break;

    // ---- PANIER ----
    case 'add_to_cart':
        $db = getDB();
        $produit_id = (int)($_POST['produit_id'] ?? 0);
        $taille = sanitize($_POST['taille'] ?? '');
        $couleur = sanitize($_POST['couleur'] ?? '');
        $quantite = max(1, (int)($_POST['quantite'] ?? 1));
        $sid = session_id();

        // Vérifier si déjà dans panier
        $stmt = $db->prepare("SELECT id, quantite FROM panier WHERE session_id=? AND produit_id=? AND taille=? AND couleur=?");
        $stmt->execute([$sid, $produit_id, $taille, $couleur]);
        $existing = $stmt->fetch();

        if ($existing) {
            $db->prepare("UPDATE panier SET quantite = quantite + ? WHERE id = ?")->execute([$quantite, $existing['id']]);
        } else {
            $db->prepare("INSERT INTO panier (session_id, produit_id, taille, couleur, quantite) VALUES (?,?,?,?,?)")
               ->execute([$sid, $produit_id, $taille, $couleur, $quantite]);
        }

        echo json_encode(['success' => true, 'count' => getCartCount(), 'message' => 'Ajouté au panier']);
        break;

    case 'remove_from_cart':
        $db = getDB();
        $id = (int)($_POST['id'] ?? 0);
        $db->prepare("DELETE FROM panier WHERE id=? AND session_id=?")->execute([$id, session_id()]);
        echo json_encode(['success' => true, 'count' => getCartCount(), 'total' => formatPrice(getCartTotal())]);
        break;

    case 'update_cart':
        $db = getDB();
        $id = (int)($_POST['id'] ?? 0);
        $qty = max(1, (int)($_POST['quantite'] ?? 1));
        $db->prepare("UPDATE panier SET quantite=? WHERE id=? AND session_id=?")->execute([$qty, $id, session_id()]);
        echo json_encode(['success' => true, 'count' => getCartCount(), 'total' => formatPrice(getCartTotal())]);
        break;

    case 'get_cart':
        $items = getCartItems();
        $formatted = [];
        foreach ($items as $item) {
            $prix = $item['prix_promo'] ?? $item['prix'];
            $item['prix_formate'] = formatPrice($prix);
            $item['sous_total'] = formatPrice($prix * $item['quantite']);
            $formatted[] = $item;
        }
        echo json_encode([
            'success' => true,
            'items' => $formatted,
            'count' => getCartCount(),
            'total' => formatPrice(getCartTotal()),
            'total_raw' => getCartTotal()
        ]);
        break;

    // ---- AUTH ----
    case 'login':
        $db = getDB();
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $stmt = $db->prepare("SELECT * FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_nom'] = $user['prenom'] . ' ' . $user['nom'];
            $_SESSION['user_role'] = $user['role'];
            echo json_encode(['success' => true, 'message' => 'Connexion réussie', 'nom' => $_SESSION['user_nom']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Email ou mot de passe incorrect']);
        }
        break;

    case 'register':
        $db = getDB();
        $prenom = sanitize($_POST['prenom'] ?? '');
        $nom = sanitize($_POST['nom'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (strlen($password) < 8) {
            echo json_encode(['success' => false, 'message' => 'Mot de passe trop court (min 8 caractères)']);
            break;
        }

        $stmt = $db->prepare("SELECT id FROM utilisateurs WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email déjà utilisé']);
            break;
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);
        $db->prepare("INSERT INTO utilisateurs (prenom, nom, email, password) VALUES (?,?,?,?)")
           ->execute([$prenom, $nom, $email, $hash]);

        echo json_encode(['success' => true, 'message' => 'Compte créé avec succès !']);
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['success' => true]);
        break;

    case 'check_auth':
        echo json_encode([
            'logged_in' => isLoggedIn(),
            'nom' => $_SESSION['user_nom'] ?? null,
            'role' => $_SESSION['user_role'] ?? null
        ]);
        break;

    // ---- COMMANDE ----
    case 'checkout':
        if (!isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'Connexion requise']);
            break;
        }
        $db = getDB();
        $items = getCartItems();
        if (empty($items)) {
            echo json_encode(['success' => false, 'message' => 'Panier vide']);
            break;
        }

        $adresse = sanitize($_POST['adresse'] ?? '');
        $methode = sanitize($_POST['methode_paiement'] ?? 'carte');
        $total = getCartTotal();
        $numero = generateOrderNumber();

        $db->prepare("INSERT INTO commandes (utilisateur_id, numero, total, adresse_livraison, methode_paiement) VALUES (?,?,?,?,?)")
           ->execute([$_SESSION['user_id'], $numero, $total, $adresse, $methode]);

        $commande_id = $db->lastInsertId();

        foreach ($items as $item) {
            $prix = $item['prix_promo'] ?? $item['prix'];
            $db->prepare("INSERT INTO commande_items (commande_id, produit_id, nom_produit, taille, couleur, quantite, prix_unitaire) VALUES (?,?,?,?,?,?,?)")
               ->execute([$commande_id, $item['id'], $item['nom'], $item['taille'], $item['couleur'], $item['quantite'], $prix]);
        }

        // Vider le panier
        $db->prepare("DELETE FROM panier WHERE session_id=?")->execute([session_id()]);

        echo json_encode(['success' => true, 'numero' => $numero, 'message' => 'Commande confirmée !']);
        break;

    default:
        echo json_encode(['error' => 'Action non reconnue']);
}
?>
