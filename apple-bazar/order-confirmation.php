<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/header.php';

$pageTitle = "Подтверждение заказа";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$orderId = (int)$_GET['id'];

// Проверяем, что заказ принадлежит текущему пользователю
try {
    $stmt = $pdo->prepare("
        SELECT o.id, o.order_date, o.total_amount, o.status, 
               COUNT(oi.id) as items_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.id = ? AND o.user_id = ?
        GROUP BY o.id
    ");
    $stmt->execute([$orderId, $_SESSION['user_id']]);
    $order = $stmt->fetch();
    
    if (!$order) {
        header("Location: index.php");
        exit();
    }
    
    // Получаем товары заказа
    $stmt = $pdo->prepare("
        SELECT oi.*, p.name, pi.image_url
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = TRUE
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Ошибка загрузки данных заказа: " . $e->getMessage());
}
?>

<section class="confirmation-section">
    <div class="confirmation-container">
        <div class="confirmation-header">
            <h1>Заказ №<?= $order['id'] ?> успешно оформлен!</h1>
            <p>Благодарим вас за покупку. Мы свяжемся с вами для подтверждения заказа.</p>
        </div>
        
        <div class="order-details">
            <h2>Детали заказа</h2>
            
            <div class="details-grid">
                <div>
                    <h3>Информация о заказе</h3>
                    <p><strong>Номер заказа:</strong> <?= $order['id'] ?></p>
                    <p><strong>Дата заказа:</strong> <?= date('d.m.Y H:i', strtotime($order['order_date'])) ?></p>
                    <p><strong>Статус:</strong> <?= $order['status'] ?></p>
                    <p><strong>Итого:</strong> <?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</p>
                </div>
                
                <div>
                    <h3>Товары</h3>
                    <div class="order-items">
                        <?php foreach ($orderItems as $item): ?>
                            <div class="order-item">
                                <div class="item-image">
                                    <?php if (!empty($item['image_url'])): ?>
                                        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                    <?php else: ?>
                                        <div class="no-image">Нет изображения</div>
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <h4><?= htmlspecialchars($item['name']) ?></h4>
                                    <p><?= $item['quantity'] ?> × <?= number_format($item['price'], 0, '', ' ') ?> ₽</p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="actions">
            <a href="account.php" class="btn-primary">Мои заказы</a>
            <a href="index.php" class="btn-secondary">Продолжить покупки</a>
        </div>
    </div>
</section>

<style>
.confirmation-section {
    padding: 60px 20px;
    background-color: var(--light-bg);
}

.confirmation-container {
    max-width: 1000px;
    margin: 0 auto;
    background: var(--white);
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.confirmation-header {
    text-align: center;
    margin-bottom: 40px;
}

.confirmation-header h1 {
    color: var(--main-blue);
    margin-bottom: 15px;
}

.details-grid {
    display: grid;
    grid-template-columns: 1fr 2fr;
    gap: 30px;
}

.order-item {
    display: grid;
    grid-template-columns: 80px 1fr;
    gap: 15px;
    margin-bottom: 15px;
}

.item-image img {
    width: 80px;
    height: 80px;
    object-fit: contain;
}

.actions {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 30px;
}

.btn-primary, .btn-secondary {
    padding: 12px 25px;
    border-radius: 30px;
    text-decoration: none;
}

.btn-primary {
    background: var(--main-blue);
    color: white;
}

.btn-secondary {
    background: white;
    color: var(--main-blue);
    border: 1px solid var(--main-blue);
}

@media (max-width: 768px) {
    .details-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<?php require_once 'includes/footer.php'; ?>