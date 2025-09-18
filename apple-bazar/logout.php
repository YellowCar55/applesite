<?php
session_start();

// Удаляем только данные пользователя, корзина остается
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);

header("Location: login.php");
exit();
?>