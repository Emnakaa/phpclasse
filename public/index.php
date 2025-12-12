<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/cart.php';
require_once __DIR__ . '/../includes/auth.php';

// Require login to access this page
require_login();

if (session_status() === PHP_SESSION_NONE) session_start();

$current_user = get_user_info();
$user_id = $current_user['id'];
$is_admin = ($current_user['role'] === 'admin');

// Handle ride publish (no auth version) & add to cart & confirm reservation minimal flows
$action = $_POST['action'] ?? $_GET['action'] ?? '';
$msg = '';

if ($action === 'publish') {
    $origin = trim($_POST['origin'] ?? '');
    $dest = trim($_POST['destination'] ?? '');
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $seats = (int)($_POST['seats'] ?? 0);
    $price = (float)($_POST['price'] ?? 0);
    if ($origin && $dest && $date && $time && $seats > 0) {
        $sid = session_id();
        $sql = "INSERT INTO rides (user_id, origin, destination, ride_date, ride_time, seats_available, price, poster_session_id) VALUES (?,?,?,?,?,?,?,?)";
        db_query($sql, 'isssidss', [$user_id, $origin, $dest, $date, $time, $seats, $price, $sid]);
        $msg = 'Trajet publié avec succès !';
    } else {
        $msg = 'Champs requis manquants.';
    }
}

if ($action === 'add_cart') {
    $ride_id = (int)($_POST['ride_id'] ?? 0);
    $qty = (int)($_POST['qty'] ?? 1);
    // verify seats
    $res = db_query('SELECT seats_available FROM rides WHERE id=?', 'i', [$ride_id]);
    if ($row = $res->fetch_assoc()) {
        if ($qty > 0 && $qty <= (int)$row['seats_available']) {
            cart_add($ride_id, $qty);
            $msg = 'Ajouté au panier';
        } else { $msg = 'Places insuffisantes.'; }
    } else { $msg = 'Trajet introuvable.'; }
}

if ($action === 'confirm') {
    $cart = cart_get();
    foreach ($cart as $ride_id => $qty) {
        // decrement seats
        db_query('UPDATE rides SET seats_available = seats_available - ? WHERE id=? AND seats_available >= ?', 'iii', [$qty, $ride_id, $qty]);
    }
    cart_clear();
    $msg = 'Réservation confirmée.';
}

if ($action === 'remove_cart') {
    $ride_id = (int)($_POST['ride_id'] ?? 0);
    cart_remove($ride_id);
    $msg = 'Trajet retiré du panier.';
}

if ($action === 'delete_ride') {
    $ride_id = (int)($_POST['ride_id'] ?? 0);
    // Only allow deleting rides published by this user
    db_query('DELETE FROM rides WHERE id=? AND user_id=?', 'ii', [$ride_id, $user_id]);
    $msg = 'Trajet supprimé avec succès.';
}

// Filters
$f_origin = trim($_GET['f_origin'] ?? '');
$f_dest = trim($_GET['f_dest'] ?? '');

$q = 'SELECT * FROM rides WHERE seats_available > 0';
$params = []; $types = '';
if ($f_origin) { $q .= ' AND origin LIKE ?'; $types .= 's'; $params[] = "%$f_origin%"; }
if ($f_dest) { $q .= ' AND destination LIKE ?'; $types .= 's'; $params[] = "%$f_dest%"; }
$q .= ' ORDER BY ride_date, ride_time';
$res_rides = db_query($q, $types, $params);
$res_my = db_query('SELECT * FROM rides WHERE user_id=? ORDER BY created_at DESC', 'i', [$user_id]);
$cart = cart_get();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Marketplace Covoiturage Premium</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/styles.css" />
</head>
<body>
<div class="container py-4">
    <!-- Welcome Header -->
    <div class="welcome-header">
        <div class="welcome-text">
            <?php if ($is_admin): ?>
                <i class="fas fa-crown"></i> Bienvenue Admin <?= h($current_user['name']) ?>
            <?php else: ?>
                <i class="fas fa-user"></i> Bienvenue <?= h($current_user['name']) ?>
            <?php endif; ?>
        </div>
        <a href="logout.php" class="btn-logout">
            <i class="fas fa-sign-out-alt me-1"></i>Déconnexion
        </a>
    </div>
    
    <!-- Hero Header -->
    <div class="hero-header">
        <h1><i class="fas fa-car-side"></i> Covoiturage Premium</h1>
        <p>Partagez vos trajets, économisez, connectez-vous</p>
    </div>
    
    <?php if ($msg): ?><div class="alert alert-info"><i class="fas fa-check-circle me-2"></i><?= h($msg) ?></div><?php endif; ?>
    
    <div class="row g-4">
        <!-- Left Column: Publish & Cart -->
        <div class="col-lg-4">
            <!-- Publish Section -->
            <div class="premium-card mb-4 fade-in">
                <h4 class="section-title"><i class="fas fa-plus-circle"></i> Publier un trajet</h4>
                <form method="post">
                    <input type="hidden" name="action" value="publish" />
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-map-marker-alt text-success"></i> Origine</label>
                        <input name="origin" class="form-control" placeholder="Ex: Paris" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-map-marker-alt text-danger"></i> Destination</label>
                        <input name="destination" class="form-control" placeholder="Ex: Lyon" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-calendar"></i> Date</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-clock"></i> Heure</label>
                        <input type="time" name="time" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-users"></i> Places disponibles</label>
                        <input type="number" name="seats" class="form-control" min="1" max="8" placeholder="Ex: 3" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><i class="fas fa-euro-sign"></i> Prix par personne (optionnel)</label>
                        <input type="number" step="0.01" name="price" class="form-control" placeholder="Ex: 15.00">
                    </div>
                    <button class="btn btn-primary w-100"><i class="fas fa-paper-plane me-2"></i>Publier le trajet</button>
                </form>
            </div>
            
            <!-- Cart Section -->
            <div class="premium-card fade-in">
                <h4 class="section-title"><i class="fas fa-shopping-cart"></i> Mon Panier</h4>
                <div class="cart-card">
                    <?php if (!$cart): ?>
                        <div class="empty-state">
                            <i class="fas fa-shopping-basket"></i>
                            <p class="mb-0">Votre panier est vide</p>
                        </div>
                    <?php else: ?>
                        <ul class="list-group mb-3">
                            <?php foreach ($cart as $rid => $qty):
                                $rres = db_query('SELECT origin,destination,price FROM rides WHERE id=?','i',[$rid]);
                                $rinfo = $rres->fetch_assoc(); ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong><?= h($rinfo['origin']) ?></strong> <i class="fas fa-arrow-right text-muted mx-1"></i> <strong><?= h($rinfo['destination']) ?></strong>
                                        <br><small class="text-muted"><i class="fas fa-user"></i> x<?= $qty ?> place(s)</small>
                                    </div>
                                    <form method="post" class="m-0">
                                        <input type="hidden" name="action" value="remove_cart" />
                                        <input type="hidden" name="ride_id" value="<?= $rid ?>" />
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-times"></i></button>
                                    </form>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <form method="post">
                            <input type="hidden" name="action" value="confirm" />
                            <button class="btn btn-success w-100"><i class="fas fa-check-circle me-2"></i>Confirmer la réservation</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Right Column: Available Rides & My Rides -->
        <div class="col-lg-8">
            <!-- Available Rides Section -->
            <div class="premium-card mb-4 fade-in">
                <h4 class="section-title"><i class="fas fa-route"></i> Trajets disponibles</h4>
                
                <!-- Filters -->
                <form method="get" class="filters-bar mb-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-5">
                            <label class="form-label mb-1"><i class="fas fa-search"></i> Origine</label>
                            <input name="f_origin" value="<?= h($f_origin) ?>" placeholder="Rechercher une ville..." class="form-control">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label mb-1"><i class="fas fa-search"></i> Destination</label>
                            <input name="f_dest" value="<?= h($f_dest) ?>" placeholder="Rechercher une ville..." class="form-control">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-secondary w-100"><i class="fas fa-filter"></i> Filtrer</button>
                        </div>
                    </div>
                </form>
                
                <!-- Rides Table -->
                <div class="table-responsive">
                    <table class="table table-premium mb-0">
                        <thead>
                            <tr>
                                <th><i class="fas fa-map-pin"></i> Origine</th>
                                <th><i class="fas fa-flag-checkered"></i> Destination</th>
                                <th><i class="far fa-calendar"></i> Date</th>
                                <th><i class="far fa-clock"></i> Heure</th>
                                <th><i class="fas fa-chair"></i> Places</th>
                                <th><i class="fas fa-euro-sign"></i> Prix</th>
                                <th><i class="fas fa-shopping-bag"></i> Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res_rides instanceof mysqli_result && $res_rides->num_rows): ?>
                            <?php while($r = $res_rides->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= h($r['origin']) ?></strong></td>
                                    <td><strong><?= h($r['destination']) ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($r['ride_date'])) ?></td>
                                    <td><?= date('H:i', strtotime($r['ride_time'])) ?></td>
                                    <td><span class="badge-premium"><?= h($r['seats_available']) ?> <i class="fas fa-user-friends"></i></span></td>
                                    <td><strong><?= h(number_format((float)$r['price'],2)) ?>€</strong></td>
                                    <td>
                                        <form method="post" class="d-flex gap-2 align-items-center">
                                            <input type="hidden" name="action" value="add_cart" />
                                            <input type="hidden" name="ride_id" value="<?= $r['id'] ?>" />
                                            <input type="number" name="qty" min="1" max="<?= $r['seats_available'] ?>" value="1" style="width:60px" class="form-control form-control-sm" />
                                            <button class="btn btn-sm btn-primary"><i class="fas fa-cart-plus"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7">
                                    <div class="empty-state">
                                        <i class="fas fa-car"></i>
                                        <p class="mb-0">Aucun trajet disponible pour le moment</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- My Rides Section -->
            <div class="premium-card fade-in">
                <h4 class="section-title"><i class="fas fa-list-alt"></i> Mes trajets publiés</h4>
                <div class="table-responsive">
                    <table class="table table-premium mb-0">
                        <thead>
                            <tr>
                                <th><i class="fas fa-map-pin"></i> Origine</th>
                                <th><i class="fas fa-flag-checkered"></i> Destination</th>
                                <th><i class="far fa-calendar"></i> Date</th>
                                <th><i class="far fa-clock"></i> Heure</th>
                                <th><i class="fas fa-chair"></i> Places</th>
                                <th><i class="fas fa-cog"></i> Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if ($res_my instanceof mysqli_result && $res_my->num_rows): ?>
                            <?php while($m = $res_my->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= h($m['origin']) ?></strong></td>
                                    <td><strong><?= h($m['destination']) ?></strong></td>
                                    <td><?= date('d/m/Y', strtotime($m['ride_date'])) ?></td>
                                    <td><?= date('H:i', strtotime($m['ride_time'])) ?></td>
                                    <td><span class="badge-premium"><?= h($m['seats_available']) ?> <i class="fas fa-user-friends"></i></span></td>
                                    <td>
                                        <form method="post" class="d-inline">
                                            <input type="hidden" name="action" value="delete_ride" />
                                            <input type="hidden" name="ride_id" value="<?= $m['id'] ?>" />
                                            <button class="btn btn-sm btn-outline-danger" data-confirm="Êtes-vous sûr de vouloir supprimer ce trajet ?"><i class="fas fa-trash-alt me-1"></i>Supprimer</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6">
                                    <div class="empty-state">
                                        <i class="fas fa-inbox"></i>
                                        <p class="mb-0">Vous n'avez publié aucun trajet</p>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
        <script src="../assets/script.js"></script>
</body>
</html>
