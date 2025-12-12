<?php
require_once __DIR__ . '/../includes/auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm = trim($_POST['confirm'] ?? '');
    
    if (!$name || !$email || !$password) {
        $error = 'Tous les champs sont requis.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Email invalide.';
    } elseif ($password !== $confirm) {
        $error = 'Les mots de passe ne correspondent pas.';
    } elseif (strlen($password) < 6) {
        $error = 'Le mot de passe doit contenir au moins 6 caractères.';
    } else {
        if (register_user($name, $email, $password)) {
            $success = 'Inscription réussie ! Vous pouvez maintenant vous connecter.';
        } else {
            $error = 'Cet email est déjà utilisé.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Inscription - Covoiturage Premium</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/styles.css" />
</head>
<body>
<div class="auth-container">
    <div class="auth-card">
        <h2><i class="fas fa-user-plus"></i> Inscription</h2>
        <p class="subtitle">Créez votre compte pour commencer</p>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle me-2"></i><?= h($error) ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i><?= h($success) ?>
            </div>
        <?php endif; ?>
        
        <form method="post">
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-user"></i> Nom complet</label>
                <input type="text" name="name" class="form-control" placeholder="Ex: Jean Dupont" value="<?= h($_POST['name'] ?? '') ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-envelope"></i> Email</label>
                <input type="email" name="email" class="form-control" placeholder="exemple@email.com" value="<?= h($_POST['email'] ?? '') ?>" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-lock"></i> Mot de passe</label>
                <input type="password" name="password" class="form-control" placeholder="Min. 6 caractères" required>
            </div>
            
            <div class="mb-3">
                <label class="form-label"><i class="fas fa-lock"></i> Confirmer mot de passe</label>
                <input type="password" name="confirm" class="form-control" placeholder="Répétez le mot de passe" required>
            </div>
            
            <button type="submit" class="btn btn-primary w-100">
                <i class="fas fa-user-plus me-2"></i>S'inscrire
            </button>
        </form>
        
        <div class="auth-link">
            Déjà un compte ? <a href="login.php">Se connecter</a>
        </div>
    </div>
</div>
<script src="../assets/script.js"></script>
</body>
</html>
