<?php
session_start();
require_once 'includes/db.php';

// Инициализация корзины в сессии, если её нет
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Обработка добавления товара в корзину
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = (int)$_POST['product_id'];
    
    // Проверяем существование товара
    try {
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$product_id]);
        
        if ($stmt->fetch()) {
            // Добавляем товар в корзину или увеличиваем количество
            if (isset($_SESSION['cart'][$product_id])) {
                $_SESSION['cart'][$product_id]++;
            } else {
                $_SESSION['cart'][$product_id] = 1;
            }
            
            // Можно добавить уведомление об успешном добавлении
            $_SESSION['cart_message'] = 'Товар добавлен в корзину';

		// Сохраняем корзину в cookie
setcookie('cart', json_encode($_SESSION['cart']), time() + 60 * 60 * 24 * 30, '/');

// Сохраняем корзину в БД (гость или авторизованный пользователь)
$cartJson = json_encode($_SESSION['cart']);

if (isset($_SESSION['user_id'])) {
    // Сохраняем для авторизованного пользователя
    $stmt = $pdo->prepare("
        INSERT INTO user_carts (user_id, cart_data, updated_at)
        VALUES (?, ?, NOW())
        ON CONFLICT (user_id)
        DO UPDATE SET cart_data = EXCLUDED.cart_data, updated_at = EXCLUDED.updated_at
    ");
    $stmt->execute([$_SESSION['user_id'], $cartJson]);
} else {
    // Сохраняем для гостя
    if (!isset($_COOKIE['guest_id'])) {
        $guestId = bin2hex(random_bytes(16));
        setcookie('guest_id', $guestId, time() + 60 * 60 * 24 * 30, '/');
    } else {
        $guestId = $_COOKIE['guest_id'];
    }

    $stmt = $pdo->prepare("
        INSERT INTO guest_carts (guest_id, cart_data, updated_at)
        VALUES (?, ?, NOW())
        ON CONFLICT (guest_id)
        DO UPDATE SET cart_data = EXCLUDED.cart_data, updated_at = EXCLUDED.updated_at
    ");
    $stmt->execute([$guestId, $cartJson]);
}

        }
    } catch (PDOException $e) {
        // Обработка ошибки, если нужно
    }
    
    // Перенаправляем, чтобы избежать повторной отправки формы
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$category = 'Accessories';

try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.description, p.base_price, pi.image_url 
        FROM products p
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = TRUE
        WHERE p.category = ?
        ORDER BY p.id DESC
    ");
    $stmt->execute([$category]);
    $products = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка загрузки товаров: " . $e->getMessage());
}

require_once 'includes/header.php';
?>

<section class="product-section">
    <h1><?= htmlspecialchars($category) ?></h1>
    
    <?php if (isset($_SESSION['cart_message'])): ?>
        <div class="cart-message">
            <?= htmlspecialchars($_SESSION['cart_message']) ?>
        </div>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>
    
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
        <div class="product-card">
            <?php if (!empty($product['image_url'])): ?>
                <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="product-image">
            <?php else: ?>
                <div class="no-image">Нет изображения</div>
            <?php endif; ?>
            <h3><?= htmlspecialchars($product['name']) ?></h3>
            <p><?= htmlspecialchars($product['description']) ?></p>
            <p class="price"><?= isset($product['base_price']) ? number_format($product['base_price'], 0, '', ' ') . ' ₽' : 'Цена не указана' ?></p>
            
            <form method="POST" class="add-to-cart-form">
                <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                <button type="submit" name="add_to_cart" class="buy-btn">Купить</button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<style>
.product-section {
    max-width: 1200px;
    margin: 30px auto;
    padding: 20px;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 30px;
}

.product-card {
    border: 1px solid #e0e0e0;
    padding: 20px;
    border-radius: 10px;
    transition: all 0.3s;
    text-align: center;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0,0,0,0.1);
}

.product-image {
    max-width: 100%;
    height: 200px;
    object-fit: contain;
    margin-bottom: 15px;
}

.no-image {
    height: 200px;
    background: #f5f5f7;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 15px;
    color: #86868b;
}

.price {
    font-weight: bold;
    font-size: 1.2rem;
    margin: 15px 0;
    color: #1d1d1f;
}

.buy-btn {
    background: #0071e3;
    color: white;
    border: none;
    padding: 10px 25px;
    border-radius: 20px;
    cursor: pointer;
    transition: background 0.3s;
    width: 100%;
}

.buy-btn:hover {
    background: #0062c3;
}

.cart-message {
    background: #d1fae5;
    color: #065f46;
    padding: 10px 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    text-align: center;
}

.add-to-cart-form {
    margin-top: 15px;
}
</style>

<?php require_once 'includes/footer.php'; ?>