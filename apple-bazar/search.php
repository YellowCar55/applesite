<?php
session_start();
require_once 'includes/db.php';
require_once 'includes/header.php';

$pageTitle = "Результаты поиска";

// Получаем поисковый запрос
$searchQuery = isset($_GET['q']) ? trim($_GET['q']) : '';

// Если запрос пустой, перенаправляем на главную
if (empty($searchQuery)) {
    header("Location: index.php");
    exit();
}

// Ищем товары в базе данных
try {
    $stmt = $pdo->prepare("
        SELECT p.id, p.name, p.base_price, p.description, pi.image_url
        FROM products p
        LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = TRUE
        WHERE p.name LIKE :query OR p.description LIKE :query
        LIMIT 20
    ");
    
    $searchParam = "%$searchQuery%";
    $stmt->bindParam(':query', $searchParam);
    $stmt->execute();
    
    $searchResults = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Ошибка поиска: " . $e->getMessage());
}
?>

<section class="search-results">
    <div class="container">
        <h1>Результаты поиска: "<?= htmlspecialchars($searchQuery, ENT_QUOTES, 'UTF-8') ?>"</h1>
        
        <?php if (empty($searchResults)): ?>
            <p>Ничего не найдено. Попробуйте изменить запрос.</p>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($searchResults as $product): ?>
                    <div class="product-card">
                        <?php if (!empty($product['image_url'])): ?>
                            <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p class="price"><?= number_format($product['base_price'], 0, '', ' ') ?> ₽</p>
                        <p><?= htmlspecialchars(mb_substr($product['description'], 0, 100)) ?>...</p>
                        <button class="buy-btn" data-product-id="<?= $product['id'] ?>">В корзину</button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.search-results {
    padding: 40px 20px;
}

.container {
    max-width: 1200px;
    margin: 0 auto;
}

.product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 20px;
    margin-top: 30px;
}

.product-card {
    border: 1px solid #e0e0e0;
    padding: 15px;
    border-radius: 10px;
    transition: transform 0.3s;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
}

.product-card img {
    width: 100%;
    height: 180px;
    object-fit: contain;
    margin-bottom: 15px;
}

.price {
    font-weight: bold;
    color: var(--main-color);
    margin: 10px 0;
}

.buy-btn {
    background: var(--main-color);
    color: white;
    border: none;
    padding: 8px 15px;
    border-radius: 20px;
    cursor: pointer;
    transition: background 0.3s;
}

.buy-btn:hover {
    background: #0062c3;
}
</style>

<?php require_once 'includes/footer.php'; ?>