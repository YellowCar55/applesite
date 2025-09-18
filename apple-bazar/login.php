<?php
ob_start();
session_start();

require_once 'includes/db.php';

$pageTitle = "Вход в систему";

if (isset($_SESSION['user_id'])) {
    ob_end_clean();
    header("Location: account.php");
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    
    if (empty($email)) $errors[] = "Email обязателен";
    if (empty($password)) $errors[] = "Пароль обязателен";
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                
                // Восстанавливаем корзину из куков
                if (isset($_COOKIE['cart'])) {
                    $_SESSION['cart'] = json_decode($_COOKIE['cart'], true);
                }
                
                ob_end_clean();
                $redirect = $_GET['redirect'] ?? 'account.php';
                header("Location: $redirect");
                exit();
            } else {
                $errors[] = "Неверный email или пароль";
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка при авторизации: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<section class="auth-section">
    <div class="auth-container">
        <h1>Вход в личный кабинет</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" name="login" class="btn-primary">Войти</button>
        </form>
        
        <div class="auth-links">
            <p>Ещё нет аккаунта? <a href="register.php">Зарегистрируйтесь</a></p>
            <p><a href="forgot-password.php">Забыли пароль?</a></p>
        </div>
    </div>
</section>

<style>
.auth-section {
    padding: 60px 20px;
    background-color: var(--light-bg);
}

.auth-container {
    max-width: 500px;
    margin: 0 auto;
    background: var(--white);
    padding: 40px;
    border-radius: 18px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.05);
}

.auth-section h1 {
    font-size: 2rem;
    text-align: center;
    margin-bottom: 30px;
    color: var(--dark-bg);
}

.auth-form {
    margin-top: 30px;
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

.auth-links {
    margin-top: 25px;
    text-align: center;
    color: var(--gray-text);
}

.auth-links a {
    color: var(--main-blue);
    text-decoration: none;
    transition: all 0.3s;
}

.auth-links a:hover {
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
</style>

<?php require_once 'includes/footer.php'; ?>