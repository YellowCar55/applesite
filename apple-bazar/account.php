<?php
// Включение буферизации вывода в самом начале
ob_start();
session_start();

require_once 'includes/db.php';

// Проверка авторизации
if (!isset($_SESSION['user_id'])) {
    ob_end_clean();
    header("Location: login.php");
    exit();
}

$pageTitle = "Личный кабинет";
$errors = [];
$success = '';

// Получение данных пользователя
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Ошибка загрузки данных пользователя: " . $e->getMessage());
}

// Обработка POST-запросов
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        // Обработка обновления профиля
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        
        // Валидация
        if (empty($name)) $errors[] = "Имя обязательно для заполнения";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Некорректный email";
        if (strlen($phone) != 11 || !is_numeric($phone)) $errors[] = "Номер телефона должен содержать 11 цифр";
        
        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?");
                $stmt->execute([$name, $email, $phone, $_SESSION['user_id']]);
                $success = "Данные успешно обновлены!";
                $user['name'] = $name;
                $user['email'] = $email;
                $user['phone'] = $phone;
            } catch (PDOException $e) {
                $errors[] = "Ошибка при обновлении данных: " . $e->getMessage();
            }
        }
    }
    elseif (isset($_POST['logout'])) {
        // Обработка выхода из аккаунта
        session_destroy();
        ob_end_clean();
        header("Location: login.php");
        exit();
    }
    elseif (isset($_POST['delete_account'])) {
        // Обработка удаления аккаунта
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $pdo->commit();
            session_destroy();
            ob_end_clean();
            header("Location: index.php");
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $errors[] = "Ошибка при удалении аккаунта: " . $e->getMessage();
        }
    }
}

// Получение истории заказов
try {
    $stmt = $pdo->prepare("
        SELECT o.id, o.order_date, o.total_amount, o.status, 
               COUNT(oi.id) as items_count
        FROM orders o
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE o.user_id = ?
        GROUP BY o.id
        ORDER BY o.order_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $orders = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Ошибка загрузки истории заказов: " . $e->getMessage());
}

// Подключение header.php только после всех возможных header()
require_once 'includes/header.php';
?>

<section class="account-section">
    <div class="account-container">
        <h1>Личный кабинет</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>
        
        <div class="account-grid">
            <div class="account-card">
                <h2>Мои данные</h2>
                <form method="POST" class="profile-form">
                    <div class="form-group">
                        <label for="name">Имя</label>
                        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Телефон</label>
                        <input type="tel" id="phone" name="phone" value="<?= htmlspecialchars($user['phone']) ?>" required>
                    </div>
                    
                    <button type="submit" name="update_profile" class="btn-primary">Сохранить изменения</button>
                </form>
                
                <form method="POST" class="logout-form">
                    <button type="submit" name="logout" class="btn-logout">Выйти из аккаунта</button>
                </form>
                
                <form method="POST" class="delete-form">
                    <button type="submit" name="delete_account" class="btn-danger" onclick="return confirm('Вы уверены, что хотите удалить аккаунт? Это действие нельзя отменить.')">Удалить аккаунт</button>
                </form>
            </div>
            
            <div class="account-card">
                <h2>История заказов</h2>
                
                <?php if (empty($orders)): ?>
                    <p>У вас пока нет заказов</p>
                <?php else: ?>
                    <div class="orders-list">
                        <?php foreach ($orders as $order): ?>
                            <div class="order-item">
                                <div class="order-header">
                                    <span class="order-id">Заказ #<?= $order['id'] ?></span>
                                    <span class="order-date"><?= date('d.m.Y H:i', strtotime($order['order_date'])) ?></span>
                                </div>
                                <div class="order-details">
                                    <span><?= $order['items_count'] ?> товар(ов)</span>
                                    <span class="order-total"><?= number_format($order['total_amount'], 0, '', ' ') ?> ₽</span>
                                </div>
                                <div class="order-status <?= strtolower($order['status']) ?>">
                                    <?= $order['status'] ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<style>
.account-section {
    padding: 60px 20px;
    background-color: var(--light-bg);
}

.account-container {
    max-width: 1200px;
    margin: 0 auto;
}

.account-section h1 {
    font-size: 2.5rem;
    text-align: center;
    margin-bottom: 50px;
    color: var(--dark-bg);
}

.account-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
}

@media (max-width: 768px) {
    .account-grid {
        grid-template-columns: 1fr;
    }
}

.account-card {
    background: var(--white);
    padding: 30px;
    border-radius: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.account-card h2 {
    font-size: 1.5rem;
    margin-bottom: 20px;
    color: var(--dark-bg);
}

.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: var(--dark-bg);
}

.form-group input {
    width: 100%;
    padding: 12px 15px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s;
}

.form-group input:focus {
    outline: none;
    border-color: var(--main-blue);
    box-shadow: 0 0 0 2px rgba(0,113,227,0.2);
}

.btn-primary {
    background: var(--main-blue);
    color: black;
    border: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    width: 100%;
    margin-top: 10px;
}

.btn-primary:hover {
    background: var(--hover-blue);
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(0,0,0,0.1);
}

.logout-form {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.btn-logout {
    background: #86868b;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    width: 100%;
}

.btn-logout:hover {
    background: #6e6e73;
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(0,0,0,0.1);
}

.delete-form {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 1px solid #eee;
}

.btn-danger {
    background: #ff3b30;
    color: white;
    border: none;
    padding: 12px 25px;
    border-radius: 30px;
    font-size: 1rem;
    font-weight: 500;
    cursor: pointer;
    transition: all 0.3s;
    width: 100%;
}

.btn-danger:hover {
    background: #ff1a0d;
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(0,0,0,0.1);
}

.orders-list {
    display: grid;
    gap: 15px;
}

.order-item {
    padding: 15px;
    border: 1px solid #eee;
    border-radius: 10px;
    transition: all 0.3s;
}

.order-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 10px rgba(0,0,0,0.05);
}

.order-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-weight: 500;
}

.order-details {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    color: var(--gray-text);
}

.order-total {
    font-weight: bold;
    color: var(--dark-bg);
}

.order-status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 500;
    margin-bottom: 10px;
}

.order-status.completed {
    background: #d1fae5;
    color: #065f46;
}

.order-status.processing {
    background: #fef3c7;
    color: #92400e;
}

.order-status.cancelled {
    background: #fee2e2;
    color: #991b1b;
}

.order-link {
    color: var(--main-blue);
    text-decoration: none;
    font-size: 0.9rem;
    transition: all 0.3s;
}

.order-link:hover {
    text-decoration: underline;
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

.alert-success {
    background: #d1fae5;
    color: #065f46;
    border: 1px solid #6ee7b7;
}
</style>

<?php require_once 'includes/footer.php'; ?>