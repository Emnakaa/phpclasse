<?php
require_once __DIR__ . '/../includes/db.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Get current user info
function get_user_info() {
    if (!is_logged_in()) return null;
    $user_id = $_SESSION['user_id'];
    $res = db_query('SELECT id, name, email, role FROM users WHERE id=?', 'i', [$user_id]);
    return $res->fetch_assoc();
}

// Check if user is admin
function is_admin() {
    $user = get_user_info();
    return $user && $user['role'] === 'admin';
}

// Require login - redirect to login page if not logged in
function require_login() {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// Require admin - redirect if not admin
function require_admin() {
    require_login();
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

// Login user
function login_user($email, $password) {
    $res = db_query('SELECT id, name, email, password, role FROM users WHERE email=?', 's', [$email]);
    $user = $res->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        return true;
    }
    return false;
}

// Register user
function register_user($name, $email, $password, $role = 'user') {
    // Check if email exists
    $res = db_query('SELECT id FROM users WHERE email=?', 's', [$email]);
    if ($res->fetch_assoc()) {
        return false; // Email already exists
    }
    
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    db_query('INSERT INTO users (name, email, password, role) VALUES (?,?,?,?)', 'ssss', [$name, $email, $hashed, $role]);
    return true;
}

// Logout user
function logout_user() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}
?>
