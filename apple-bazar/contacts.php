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

$pageTitle = "Контакты";
require_once 'includes/header.php';
?>

<section class="contacts-section">
    <div class="contacts-container">
        <h1>Наши контакты</h1>
        
        <div class="contacts-grid">
            <div class="contacts-info">
                <h2>Контактная информация</h2>
                
                <div class="contact-item">
                    <div class="contact-icon">📍</div>
                    <div>
                        <h3>Адрес</h3>
                        <p>Москва, ул. Тверская, 18</p>
                        <p class="small-text">Ежедневно с 10:00 до 21:00</p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">📞</div>
                    <div>
                        <h3>Телефон</h3>
                        <p><a href="tel:+79620301509">+7 (962) 030-15-09</a></p>
                    </div>
                </div>
                
                <div class="contact-item">
                    <div class="contact-icon">✉️</div>
                    <div>
                        <h3>Email</h3>
                        <p><a href="mailto:info@apple-bazar.ru">info@apple-bazar.ru</a></p>
                    </div>
                </div>
                
                <div class="social-links">
                    <a href="https://wa.me/79620301509" class="social-link whatsapp">WhatsApp</a>
                    <a href="https://t.me/applebazar" class="social-link telegram">Telegram</a>
                </div>
            </div>
            
            <div class="contacts-map">
                <iframe src="https://yandex.ru/map-widget/v1/?um=constructor%3A1a2b3c4d5e6f7g8h9i0j&amp;source=constructor" 
                        width="100%" 
                        height="100%" 
                        frameborder="0"
                        style="border-radius: 12px;"></iframe>
            </div>
        </div>
        
        <div class="contact-form">
            <h2>Остались вопросы?</h2>
            <form action="/send-message" method="POST">
                <div class="form-group">
                    <input type="text" name="name" placeholder="Ваше имя" required>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email" required>
                </div>
                <div class="form-group">
                    <input type="tel" name="phone" placeholder="Телефон">
                </div>
                <div class="form-group">
                    <textarea name="message" placeholder="Ваш вопрос" rows="5" required></textarea>
                </div>
                <button type="submit" class="submit-btn">Отправить сообщение</button>
            </form>
        </div>
    </div>
</section>

<style>
    .contacts-section {
        padding: 60px 20px;
        background-color: var(--light-bg);
    }
    
    .contacts-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .contacts-section h1 {
        font-size: 2.5rem;
        text-align: center;
        margin-bottom: 50px;
        color: var(--dark-bg);
    }
    
    .contacts-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 40px;
        margin-bottom: 60px;
    }
    
    .contacts-info {
        background: var(--white);
        padding: 30px;
        border-radius: 18px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
    }
    
    .contacts-info h2 {
        font-size: 1.8rem;
        margin-bottom: 30px;
        color: var(--dark-bg);
    }
    
    .contact-item {
        display: flex;
        gap: 20px;
        margin-bottom: 25px;
        align-items: flex-start;
    }
    
    .contact-icon {
        font-size: 1.5rem;
        margin-top: 5px;
    }
    
    .contact-item h3 {
        font-size: 1.2rem;
        margin-bottom: 5px;
        color: var(--dark-bg);
    }
    
    .contact-item p {
        color: var(--gray-text);
    }
    
    .contact-item a {
        color: var(--main-blue);
        text-decoration: none;
        transition: var(--transition);
    }
    
    .contact-item a:hover {
        text-decoration: underline;
    }
    
    .small-text {
        font-size: 0.9rem;
        margin-top: 5px;
    }
    
    .social-links {
        display: flex;
        gap: 15px;
        margin-top: 30px;
    }
    
    .social-link {
        padding: 12px 25px;
        border-radius: 30px;
        color: white;
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition);
    }
    
    .whatsapp {
        background: #25D366;
    }
    
    .telegram {
        background: #0088cc;
    }
    
    .social-link:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
    }
    
    .contacts-map {
        height: 400px;
        background: #eee;
        border-radius: 18px;
        overflow: hidden;
    }
    
    .contact-form {
        background: var(--white);
        padding: 40px;
        border-radius: 18px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        max-width: 800px;
        margin: 0 auto;
    }
    
    .contact-form h2 {
        font-size: 1.8rem;
        text-align: center;
        margin-bottom: 30px;
        color: var(--dark-bg);
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-group input,
    .form-group textarea {
        width: 100%;
        padding: 15px;
        border: 1px solid #ddd;
        border-radius: 8px;
        font-size: 1rem;
        transition: var(--transition);
    }
    
    .form-group input:focus,
    .form-group textarea:focus {
        outline: none;
        border-color: var(--main-blue);
        box-shadow: 0 0 0 2px rgba(0,113,227,0.2);
    }
    
    .submit-btn {
        background: var(--main-blue);
        color: white;
        border: none;
        padding: 15px 30px;
        border-radius: 30px;
        font-size: 1rem;
        font-weight: 500;
        cursor: pointer;
        transition: var(--transition);
        width: 100%;
    }
    
    .submit-btn:hover {
        background: var(--hover-blue);
        transform: translateY(-2px);
        box-shadow: 0 5px 10px rgba(0,0,0,0.1);
    }
    
    @media (max-width: 768px) {
        .contacts-grid {
            grid-template-columns: 1fr;
        }
        
        .contacts-map {
            height: 300px;
        }
        
        .contact-form {
            padding: 30px 20px;
        }
    }
</style>

<?php require_once 'includes/footer.php'; ?>