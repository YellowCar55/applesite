<?php
require_once 'includes/db.php';
require_once 'includes/header.php';

$searchQuery = $_GET['q'] ?? '';

if (!empty($searchQuery)) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM products 
                              WHERE name ILIKE :query OR description ILIKE :query
                              ORDER BY id DESC");
        $stmt->execute(['query' => "%$searchQuery%"]);
        $results = $stmt->fetchAll();
    } catch (PDOException $e) {
        die("Ошибка поиска: " . $e->getMessage());
    }
}
?>

<section style="max-width: 1200px; margin: 30px auto; padding: 20px;">
    <h1 style="margin-bottom: 20px;">Результаты поиска: "<?= htmlspecialchars($searchQuery) ?>"</h1>
    
    <?php if (!empty($searchQuery)): ?>
        <?php if (!empty($results)): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
                <?php foreach ($results as $product): ?>
                    <div style="border: 1px solid #e0e0e0; padding: 15px; border-radius: 8px;">
                        <h3><?= htmlspecialchars($product['name']) ?></h3>
                        <p><?= htmlspecialchars($product['description']) ?></p>
                        <p style="font-weight: bold; margin-top: 10px;"><?= $product['price'] ?> ₽</p>
                        <p style="color: #86868b; font-size: 0.9rem;">Категория: <?= $product['category'] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Товары не найдены. Попробуйте изменить запрос.</p>
        <?php endif; ?>
    <?php else: ?>
        <p>Введите поисковый запрос в поле выше.</p>
    <?php endif; ?>
</section>

<?php require_once 'includes/footer.php'; ?>