<?php
session_start();
require_once 'includes/db.php';


$pageTitle = "Оформление заказа";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout");
    exit();
}

if (empty($_SESSION['cart'])) {
    header("Location: cart.php");
    exit();
}

// Получаем данные пользователя
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Ошибка загрузки данных пользователя: " . $e->getMessage());
}

// Обработка оформления заказа
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $address = trim($_POST['address']);
    $paymentMethod = $_POST['payment_method'];
    
    // Валидация
    if (empty($address)) $errors[] = "Адрес доставки обязателен";
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Считаем общую сумму
            $total = 0;
            foreach ($_SESSION['cart'] as $productId => $quantity) {
                $stmt = $pdo->prepare("SELECT base_price FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                $total += $product['base_price'] * $quantity;
            }
            
            // Создаем заказ
            $stmt = $pdo->prepare("
                INSERT INTO orders (user_id, total_amount, shipping_address, payment_method)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['user_id'],
                $total,
                $address,
                $paymentMethod
            ]);
            $orderId = $pdo->lastInsertId();
            
            // Добавляем товары в заказ
            foreach ($_SESSION['cart'] as $productId => $quantity) {
                $stmt = $pdo->prepare("SELECT base_price FROM products WHERE id = ?");
                $stmt->execute([$productId]);
                $product = $stmt->fetch();
                
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price)
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([
                    $orderId,
                    $productId,
                    $quantity,
                    $product['base_price']
                ]);
            }
            
            $pdo->commit();
            unset($_SESSION['cart']);
            header("Location: order-confirmation.php?id=$orderId");
            exit();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка при оформлении заказа: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';

// Получаем товары для отображения
$cartItems = [];
$totalAmount = 0;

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
?>

<section class="checkout-section">
    <div class="checkout-container">
        <h1>Оформление заказа</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="checkout-grid">
            <div class="checkout-form">
                <h2>Данные доставки</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="name">Имя</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly>
                    </div>
                    
                    <div class="form-group">
                        <label for="address">Адрес доставки*</label>
                        <input type="text" id="address" name="address" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Способ оплаты</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="cash">Наличными при получении</option>
                            <option value="card">Банковской картой онлайн</option>
                        </select>
                    </div>
                    
                    <button type="submit" name="place_order" class="btn-primary">Подтвердить заказ</button>
                </form>
            </div>
            
            <div class="checkout-summary">
                <h2>Ваш заказ</h2>
                <div class="order-items">
                    <?php foreach ($cartItems as $item): ?>
                        <div class="order-item">
                            <div class="item-image">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?= htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <?php else: ?>
                                    <div class="no-image">Нет изображения</div>
                                <?php endif; ?>
                            </div>
                            <div class="item-details">
                                <h3><?= htmlspecialchars($item['name']) ?></h3>
                                <p><?= $item['quantity'] ?> × <?= number_format($item['price'], 0, '', ' ') ?> ₽</p>
                            </div>
                            <div class="item-total">
                                <?= number_format($item['total'], 0, '', ' ') ?> ₽
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="order-total">
                    <div class="total-row">
                        <span>Итого:</span>
                        <span><?= number_format($totalAmount, 0, '', ' ') ?> ₽</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.checkout-section {
    padding: 60px 20px;
    background-color: var(--light-bg);
}

.checkout-container {
    max-width: 1200px;
    margin: 0 auto;
}

.checkout-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

.checkout-form, .checkout-summary {
    background: var(--white);
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
}

.form-group input, .form-group select {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
}

.order-item {
    display: grid;
    grid-template-columns: 80px 1fr auto;
    gap: 15px;
    margin-bottom: 15px;
    padding-bottom: 15px;
    border-bottom: 1px solid #eee;
}

.item-image img {
    width: 80px;
    height: 80px;
    object-fit: contain;
}

.order-total {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.total-row {
    display: flex;
    justify-content: space-between;
    font-weight: bold;
    font-size: 1.1rem;
}

.btn-primary {
    background: var(--main-blue);
    color: black;
    border: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-size: 1rem;
    cursor: pointer;
    width: 100%;
    margin-top: 20px;
}

.alert {
    padding: 15px;
    border-radius: 8px;
    margin-bottom: 30px;
}

.alert-danger {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fca5a5;
}

@media (max-width: 768px) {
    .checkout-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>