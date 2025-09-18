<?php
session_start();
require_once 'includes/db.php';
// Загружаем корзину (приоритет: сессия > user_carts > guest_carts > cookie)
if (!isset($_SESSION['cart'])) {
    if (isset($_SESSION['user_id'])) {
        // Авторизованный пользователь
        $stmt = $pdo->prepare("SELECT cart_data FROM user_carts WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $data = $stmt->fetchColumn();
        $_SESSION['cart'] = $data ? json_decode($data, true) : [];
    } else {
        // Гость
        if (!isset($_COOKIE['guest_id'])) {
            $guestId = bin2hex(random_bytes(16));
            setcookie('guest_id', $guestId, time() + 60 * 60 * 24 * 30, '/');
        } else {
            $guestId = $_COOKIE['guest_id'];
        }

        // Пытаемся загрузить корзину из guest_carts
        $stmt = $pdo->prepare("SELECT cart_data FROM guest_carts WHERE guest_id = ?");
        $stmt->execute([$guestId]);
        $data = $stmt->fetchColumn();

        if ($data) {
            $_SESSION['cart'] = json_decode($data, true);
        } elseif (isset($_COOKIE['cart'])) {
            $_SESSION['cart'] = json_decode($_COOKIE['cart'], true);
        } else {
            $_SESSION['cart'] = [];
        }
    }
}
require_once 'includes/header.php';

$pageTitle = "Корзина";





// Отображение корзины (остальной код без изменений)
$cartItems = [];
$totalAmount = 0;

if (!empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    
    try {
        $stmt = $pdo->prepare("
            SELECT p.id, p.name, p.base_price, pi.image_url 
            FROM products p
            LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = TRUE
            WHERE p.id IN ($placeholders)
        ");
        $stmt->execute($productIds);
        $products = $stmt->fetchAll();
        
        foreach ($products as $product) {
            $quantity = $_SESSION['cart'][$product['id']];
            $total = $product['base_price'] * $quantity;
            
            $cartItems[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['base_price'],
                'image' => $product['image_url'],
                'quantity' => $quantity,
                'total' => $total
            ];
            
            $totalAmount += $total;
        }
    } catch (PDOException $e) {
        die("Ошибка загрузки товаров: " . $e->getMessage());
    }
}

// Остальной код без изменений
?>

<section class="cart-section">
    <div class="cart-container">
        <h1>Корзина</h1>
        
        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <p>Ваша корзина пуста</p>
                <a href="index.php" class="btn-primary">Вернуться к покупкам</a>
            </div>
        <?php else: ?>
            <div class="cart-grid">
                <div class="cart-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="cart-item">
                            <div class="cart-item-image">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <?php else: ?>
                                    <div class="no-image">Нет изображения</div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="cart-item-details">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <p class="price"><?= number_format($item['price'], 0, '', ' ') ?> ₽</p>
                                
                                <form method="POST" action="update-cart.php" class="quantity-form">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="submit" name="action" value="decrease">-</button>
                                    <span><?= $item['quantity'] ?></span>
                                    <button type="submit" name="action" value="increase">+</button>
                                </form>
                            </div>
                            
                            <div class="cart-item-total">
                                <p><?= number_format($item['total'], 0, '', ' ') ?> ₽</p>
                                <form method="POST" action="update-cart.php">
                                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                                    <button type="submit" name="action" value="remove" class="remove-btn">Удалить</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
		<form method="POST" action="update-cart.php" onsubmit="return confirm('Вы уверены, что хотите удалить все товары из корзины?');">
    <button type="submit" name="action" value="clear_all" class="btn-secondary" style="width: 100%; margin-top: 10px;">
        Удалить всё
    </button>
</form>
                </div>
                
                <div class="cart-summary">
                    <h2>Итого</h2>
                    <div class="summary-row">
                        <span>Товары (<?= count($cartItems) ?>)</span>
                        <span><?= number_format($totalAmount, 0, '', ' ') ?> ₽</span>
                    </div>
                    <div class="summary-row">
                        <span>Доставка</span>
                        <span>Бесплатно</span>
                    </div>
                    <div class="summary-row total">
                        <span>Общая сумма</span>
                        <span><?= number_format($totalAmount, 0, '', ' ') ?> ₽</span>
                    </div>
                    
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <a href="checkout.php" class="btn-primary">Оформить заказ</a>
                    <?php else: ?>
                        <div class="auth-required">
                            <p>Для оформления заказа необходимо войти в систему</p>
                            <div class="auth-buttons">
                                <a href="login.php?redirect=cart" class="btn-primary">Войти</a>
                                <a href="register.php" class="btn-secondary">Зарегистрироваться</a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.cart-section {
    padding: 60px 20px;
    background-color: var(--light-bg);
}

.cart-container {
    max-width: 1200px;
    margin: 0 auto;
}

.empty-cart {
    text-align: center;
    background: var(--white);
    padding: 50px;
    border-radius: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.cart-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 30px;
}

.cart-items {
    display: grid;
    gap: 20px;
}

.cart-item {
    display: grid;
    grid-template-columns: 100px 1fr 150px;
    gap: 20px;
    background: var(--white);
    padding: 20px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.cart-item-image img {
    width: 100%;
    height: 100px;
    object-fit: contain;
}

.quantity-form {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 15px;
}

.quantity-form button {
    width: 30px;
    height: 30px;
    border: 1px solid #ddd;
    background: white;
    border-radius: 50%;
    cursor: pointer;
}

.cart-summary {
    background: var(--white);
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    position: sticky;
    top: 20px;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.summary-row.total {
    font-weight: bold;
    font-size: 1.1rem;
    margin-top: 10px;
    border-bottom: none;
}

.remove-btn {
    background: none;
    border: none;
    color: #ff3b30;
    cursor: pointer;
}

.auth-required {
    margin-top: 20px;
    text-align: center;
}

.btn-primary, .btn-secondary {
    display: block;
    text-align: center;
    padding: 12px;
    border-radius: 30px;
    margin-top: 15px;
}

.btn-primary {
    background: var(--main-blue);
    color: black;
}

.btn-secondary {
    background: white;
    color: var(--main-blue);
    border: 1px solid var(--main-blue);
}

@media (max-width: 768px) {
    .cart-grid {
        grid-template-columns: 1fr;
    }
    
    .cart-item {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>