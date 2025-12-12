<?php
require_once __DIR__ . '/../config.php';

function db_connect() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            die('Erreur connexion DB: ' . $conn->connect_error);
        }
        $conn->set_charset('utf8mb4');
    }
    return $conn;
}

function db_query($sql, $types = '', $params = []) {
    $conn = db_connect();
    if ($types && $params) {
        $stmt = $conn->prepare($sql);
        if (!$stmt) {
            die('Prepare failed: ' . $conn->error);
        }
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) {
            die('Execute failed: ' . $stmt->error);
        }
        return $stmt->get_result() ?: true;
    } else {
        return $conn->query($sql);
    }
}

function h($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }
?>
