<?php
// Simple session cart handling
if (session_status() === PHP_SESSION_NONE) session_start();

function cart_get(): array { return $_SESSION['cart'] ?? []; }
function cart_save(array $cart): void { $_SESSION['cart'] = $cart; }

function cart_add(int $ride_id, int $qty): void {
    $cart = cart_get();
    if (isset($cart[$ride_id])) { $cart[$ride_id] += $qty; } else { $cart[$ride_id] = $qty; }
    cart_save($cart);
}

function cart_remove(int $ride_id): void {
    $cart = cart_get();
    unset($cart[$ride_id]);
    cart_save($cart);
}

function cart_clear(): void { unset($_SESSION['cart']); }
?>
