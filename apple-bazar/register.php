<?php
ob_start();
session_start();

require_once 'includes/db.php';

$pageTitle = "Регистрация";

// Если пользователь уже авторизован, перенаправляем в ЛК
if (isset($_SESSION['user_id'])) {
    ob_end_clean();
    header("Location: account.php");
    exit();
}

$errors = [];

// Обработка формы регистрации
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = trim($_POST['password']);
    $confirmPassword = trim($_POST['confirm_password']);
    
    // Валидация
    if (empty($name)) {
        $errors[] = "Имя обязательно для заполнения";
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Некорректный email";
    }
    
    if (empty($phone) || strlen($phone) != 11 || !is_numeric($phone)) {
        $errors[] = "Номер телефона должен содержать 11 цифр";
    }
    
    if (empty($password) || strlen($password) < 8) {
        $errors[] = "Пароль должен содержать минимум 8 символов";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Пароли не совпадают";
    }
    
    if (empty($errors)) {
        try {
            // Проверка, есть ли уже пользователь с таким email
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->fetch()) {
                $errors[] = "Пользователь с таким email уже существует";
            } else {
                // Хеширование пароля
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                
                // Создание пользователя
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $hashedPassword]);
                
                // Автоматическая авторизация
                $userId = $pdo->lastInsertId();
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $name;
                
                ob_end_clean();
                header("Location: account.php");
                exit();
            }
        } catch (PDOException $e) {
            $errors[] = "Ошибка при регистрации: " . $e->getMessage();
        }
    }
}

require_once 'includes/header.php';
?>

<section class="auth-section">
    <div class="auth-container">
        <h1>Регистрация</h1>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <?php foreach ($errors as $error): ?>
                    <p><?= htmlspecialchars($error) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" class="auth-form">
            <div class="form-group">
                <label for="name">Имя</label>
                <input type="text" id="name" name="name" required>
            </div>
            
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required>
            </div>
            
            <div class="form-group">
                <label for="phone">Телефон (11 цифр)</label>
                <input type="tel" id="phone" name="phone" required minlength="11" maxlength="11">
            </div>
            
            <div class="form-group">
                <label for="password">Пароль (минимум 8 символов)</label>
                <input type="password" id="password" name="password" required minlength="8">
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Подтвердите пароль</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="8">
            </div>
            
            <button type="submit" name="register" class="btn-primary">Зарегистрироваться</button>
        </form>
        
        <div class="auth-links">
            <p>Уже есть аккаунт? <a href="login.php">Войдите</a></p>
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
    color: white;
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