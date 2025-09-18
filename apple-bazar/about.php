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
        }
    } catch (PDOException $e) {
        // Обработка ошибки, если нужно
    }
    
    // Перенаправляем, чтобы избежать повторной отправки формы
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

$pageTitle = "О нас";
require_once 'includes/header.php';
?>


<section class="about-section">
    <div class="about-container">
        <h1>Apple Bazar — официальный партнёр Apple</h1>
        
        <div class="about-grid">
            <div class="about-card">
                <h2>Наша история</h2>
                <p>Основанный в 2023 году, Apple Bazar быстро стал ведущим поставщиком техники Apple в России. Мы начинались как небольшой магазин в Москве, а теперь доставляем технику по всей стране.</p>
            </div>
            
            <div class="about-card">
                <h2>Наши принципы</h2>
                <ul class="principles-list">
                    <li>100% оригинальная продукция</li>
                    <li>Официальная гарантия Apple</li>
                    <li>Профессиональные консультации</li>
                    <li>Быстрая доставка</li>
                </ul>
            </div>
            
            <div class="about-card full-width">
                <h2>Почему выбирают нас</h2>
                <div class="advantages-grid">
                    <div class="advantage-item">
                        <div class="advantage-icon">✓</div>
                        <h3>Оригинальная продукция</h3>
                        <p>Все товары поставляются напрямую от производителя</p>
                    </div>
                    <div class="advantage-item">
                        <div class="advantage-icon">🛡️</div>
                        <h3>Гарантия 2 года</h3>
                        <p>Расширенная гарантия на всю технику</p>
                    </div>
                    <div class="advantage-item">
                        <div class="advantage-icon">🚚</div>
                        <h3>Быстрая доставка</h3>
                        <p>Отправка в день заказа по всей России</p>
                    </div>
                    <div class="advantage-item">
                        <div class="advantage-icon">🔄</div>
                        <h3>Легкий возврат</h3>
                        <p>14 дней на возврат без вопросов</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
    .about-section {
        padding: 60px 20px;
        background-color: var(--light-bg);
    }
    
    .about-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .about-section h1 {
        font-size: 2.5rem;
        text-align: center;
        margin-bottom: 50px;
        color: var(--dark-bg);
    }
    
    .about-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
    }
    
    .about-card {
        background: var(--white);
        padding: 30px;
        border-radius: 18px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .about-card h2 {
        font-size: 1.5rem;
        margin-bottom: 20px;
        color: var(--dark-bg);
    }
    
    .about-card p {
        color: var(--gray-text);
        line-height: 1.7;
    }
    
    .full-width {
        grid-column: 1 / -1;
    }
    
    .principles-list {
        list-style: none;
    }
    
    .principles-list li {
        padding: 10px 0;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        color: var(--gray-text);
    }
    
    .principles-list li:before {
        content: "•";
        color: var(--main-blue);
        margin-right: 10px;
    }
    
    .advantages-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
        margin-top: 20px;
    }
    
    .advantage-item {
        text-align: center;
        padding: 20px;
    }
    
    .advantage-icon {
        font-size: 2rem;
        margin-bottom: 15px;
        color: var(--main-blue);
    }
    
    .advantage-item h3 {
        margin: 10px 0;
        font-size: 1.2rem;
    }
    
    @media (max-width: 768px) {
        .about-section h1 {
            font-size: 2rem;
        }
        
        .about-card {
            padding: 20px;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?>