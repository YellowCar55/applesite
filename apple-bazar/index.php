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
            
            // Уведомление об успешном добавлении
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
        // Обработка ошибки
    }
    
    // Перенаправляем ДО любого вывода
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Подключаем header.php только после всех возможных перенаправлений
require_once 'includes/header.php';
?>

<section style="padding: 50px 0; text-align: center;">
    <h1 style="font-size: 2.5rem; margin-bottom: 20px;">Добро пожаловать в Apple Bazar</h1>
    <p style="font-size: 1.2rem; color: #86868b; max-width: 800px; margin: 0 auto;">
        Магазин оригинальной техники Apple по лучшим ценам. У нас вы найдете iPhone, MacBook и аксессуары с гарантией.
    </p>
</section>

<section style="max-width: 1200px; margin: 0 auto; padding: 20px;">
    <?php if (isset($_SESSION['cart_message'])): ?>
        <div style="background: #d1fae5; color: #065f46; padding: 10px 15px; border-radius: 5px; margin-bottom: 20px; text-align: center;">
            <?= htmlspecialchars($_SESSION['cart_message']) ?>
        </div>
        <?php unset($_SESSION['cart_message']); ?>
    <?php endif; ?>
    
    <h2 style="margin-bottom: 20px;">Новинки</h2>
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
        <?php
        try {
            $stmt = $pdo->query("
                SELECT p.id, p.name, p.description, p.base_price, pi.image_url 
                FROM products p
                LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = TRUE
                ORDER BY p.id DESC LIMIT 3
            ");
            
            while ($row = $stmt->fetch()) {
                echo '<div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 8px; text-align: center;">';
                
                // Изображение товара
                if (!empty($row['image_url'])) {
                    echo '<img src="'.htmlspecialchars($row['image_url']).'" alt="'.htmlspecialchars($row['name']).'" style="max-width: 100%; height: 200px; object-fit: contain; margin-bottom: 15px;">';
                } else {
                    echo '<div style="height: 200px; background: #f5f5f7; display: flex; align-items: center; justify-content: center; margin-bottom: 15px;">
                            <span>Нет изображения</span>
                          </div>';
                }
                
                echo '<h3>' . htmlspecialchars($row['name']) . '</h3>';
                echo '<p style="min-height: 60px;">' . htmlspecialchars($row['description']) . '</p>';
                
                if (isset($row['base_price'])) {
                    echo '<p style="font-weight: bold; margin: 15px 0;">' . number_format($row['base_price'], 0, '', ' ') . ' ₽</p>';
                } else {
                    echo '<p style="font-weight: bold; margin: 15px 0;">Цена не указана</p>';
                }
                
                echo '<form method="POST" style="margin-top: 15px;">
                        <input type="hidden" name="product_id" value="' . $row['id'] . '">
                        <button type="submit" name="add_to_cart" style="background: #0071e3; color: white; border: none; padding: 10px 20px; border-radius: 20px; cursor: pointer; width: 100%;">Купить</button>
                      </form>';
                echo '</div>';
            }
        } catch (PDOException $e) {
            echo "<p>Ошибка загрузки товаров: " . $e->getMessage() . "</p>";
        }
        ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>