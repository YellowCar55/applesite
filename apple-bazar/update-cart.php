<?php
session_start();
require_once 'includes/db.php';

// Генерация уникального ID для гостей
function getGuestId() {
    if (!isset($_COOKIE['guest_id'])) {
        $guestId = bin2hex(random_bytes(16));
        setcookie('guest_id', $guestId, time() + 60 * 60 * 24 * 30, '/');
    } else {
        $guestId = $_COOKIE['guest_id'];
    }
    return $guestId;
}

// Обработка POST-запроса
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];

    // Загружаем корзину
    if (!isset($_SESSION['cart'])) {
        if (isset($_COOKIE['cart'])) {
            $_SESSION['cart'] = json_decode($_COOKIE['cart'], true);
        } else {
            $guestId = getGuestId();
            $stmt = $pdo->prepare("SELECT cart_data FROM guest_carts WHERE guest_id = ?");
            $stmt->execute([$guestId]);
            $data = $stmt->fetchColumn();
            $_SESSION['cart'] = $data ? json_decode($data, true) : [];
        }
    }

    // === Действия ===
    if ($action === 'clear_all') {
        // Удалить всю корзину
        $_SESSION['cart'] = [];

        // Очистить в БД
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("DELETE FROM user_carts WHERE user_id = ?");
            $stmt->execute([$_SESSION['user_id']]);
        } else {
            $guestId = getGuestId();
            $stmt = $pdo->prepare("DELETE FROM guest_carts WHERE guest_id = ?");
            $stmt->execute([$guestId]);
        }

        // Очистить cookie
        setcookie('cart', '', time() - 3600, '/');
    } elseif (isset($_POST['product_id'])) {
        $productId = (int)$_POST['product_id'];

        // Обновляем конкретный товар
        switch ($action) {
            case 'increase':
                $_SESSION['cart'][$productId] = ($_SESSION['cart'][$productId] ?? 0) + 1;
                break;
            case 'decrease':
                if (isset($_SESSION['cart'][$productId]) && $_SESSION['cart'][$productId] > 1) {
                    $_SESSION['cart'][$productId]--;
                } else {
                    unset($_SESSION['cart'][$productId]);
                }
                break;
            case 'remove':
                unset($_SESSION['cart'][$productId]);
                break;
        }

        // Обновляем cookie
        setcookie('cart', json_encode($_SESSION['cart']), time() + 60 * 60 * 24 * 30, '/');

        // Обновляем БД
        $cartJson = json_encode($_SESSION['cart']);
        if (isset($_SESSION['user_id'])) {
            $stmt = $pdo->prepare("
                INSERT INTO user_carts (user_id, cart_data, updated_at)
                VALUES (?, ?, NOW())
                ON CONFLICT (user_id)
                DO UPDATE SET cart_data = EXCLUDED.cart_data, updated_at = EXCLUDED.updated_at
            ");
            $stmt->execute([$_SESSION['user_id'], $cartJson]);
        } else {
            $guestId = getGuestId();
            $stmt = $pdo->prepare("
                INSERT INTO guest_carts (guest_id, cart_data, updated_at)
                VALUES (?, ?, NOW())
                ON CONFLICT (guest_id)
                DO UPDATE SET cart_data = EXCLUDED.cart_data, updated_at = EXCLUDED.updated_at
            ");
            $stmt->execute([$guestId, $cartJson]);
        }
    }

    header("Location: cart.php");
    exit();
}
